"""Pure synthetic regression tests; never invoke real Docker."""
import contextlib
import copy
import io
import json
import subprocess
import sys
import unittest
from unittest.mock import patch

import recovery_oci_diagnostic as diag
import recovery_ingress_smoke as smoke
from recovery_bounded_capture import capture, CaptureLimit

IMAGE = "sha256:" + "a" * 64
CID = "b" * 64
CANARY = "synthetic-private-canary"


def record():
    return {"Id": IMAGE, "Config": {"Entrypoint": ["docker-php-entrypoint"],
            "Cmd": ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"],
            "WorkingDir": "/var/www/html", "User": "", "Env": [CANARY]}}


def encoded(value):
    return json.dumps(value).encode()


class DiagnosticTests(unittest.TestCase):
    def checked(self, raw):
        output = io.StringIO()
        with patch.object(diag, "lifecycle", return_value=raw) as call:
            with contextlib.redirect_stdout(output), contextlib.redirect_stderr(output):
                diag.check_image(IMAGE)
        call.assert_called_once_with(["docker", "image", "inspect", IMAGE], "image_config")
        self.assertNotIn(CANARY, output.getvalue())
        return json.loads(output.getvalue())

    def rejected(self, raw):
        output = io.StringIO()
        with patch.object(diag, "lifecycle", return_value=raw), contextlib.redirect_stdout(output), contextlib.redirect_stderr(output):
            with self.assertRaises(RuntimeError) as failure:
                diag.check_image(IMAGE)
        self.assertNotIn(CANARY, str(failure.exception))
        self.assertNotIn(CANARY, output.getvalue())

    def test_valid(self):
        result = self.checked(encoded([record()]))
        self.assertEqual(result["stage"], "image_config")
        self.assertTrue(all(result[k] is True for k in (
            "image_exact", "entrypoint_expected", "cmd_expected", "workdir_expected", "root_default")))

    def test_invalid_envelopes(self):
        for raw in (b"", b"\xff", b"not-json", b"[" * 2000, b" " * 16385,
                    encoded({}), encoded([]), encoded([None]), encoded([record(), record()]),
                    b'[{"Id":"a","Id":"b"}]', b'[{"Config":NaN}]'):
            with self.subTest(length=len(raw)):
                self.rejected(raw)

    def test_missing_fields(self):
        for field in ("Id", "Config", "Entrypoint", "Cmd", "WorkingDir"):
            value = record()
            del (value if field in ("Id", "Config") else value["Config"])[field]
            with self.subTest(field=field):
                self.rejected(encoded([value]))

    def test_wrong_values_and_types(self):
        for field, wrong in (("Id", CANARY), ("Config", None), ("Entrypoint", [CANARY]),
                             ("Entrypoint", None), ("Cmd", [True]), ("Cmd", [CANARY]),
                             ("WorkingDir", CANARY), ("User", CANARY), ("User", 0)):
            value = record()
            (value if field in ("Id", "Config") else value["Config"])[field] = wrong
            with self.subTest(field=field):
                self.rejected(encoded([value]))

    def test_subprocess_failures_are_safe(self):
        failures = [
            {"return_value": subprocess.CompletedProcess([CANARY], 1, CANARY.encode(), CANARY.encode())},
            {"side_effect": subprocess.TimeoutExpired([CANARY], 30, output=CANARY.encode(), stderr=CANARY.encode())},
            {"side_effect": OSError(13, CANARY)},
            {"side_effect": CaptureLimit("private CLI output limit")},
        ]
        for settings, kind in zip(failures, ("docker_exit", "timeout", "os_error", "output_limit")):
            output = io.StringIO()
            with patch.object(smoke, "capture", **settings), contextlib.redirect_stdout(output), contextlib.redirect_stderr(output):
                with self.assertRaises(RuntimeError) as failure:
                    diag.check_image(IMAGE)
            self.assertNotIn(CANARY, output.getvalue())
            self.assertNotIn(CANARY, str(failure.exception))
            self.assertEqual(json.loads(output.getvalue())["result"], "fail")
            event = json.loads(output.getvalue())
            self.assertEqual(event["kind"], kind)
            keys = {"stage", "result", "kind"}
            if kind == "docker_exit":
                keys |= {"returncode", "category", "oci_causes"}
                self.assertEqual((event["returncode"], event["category"], event["oci_causes"]),
                                 (1, "unclassified", ["unclassified"]))
            elif kind == "os_error":
                keys.add("errno")
                self.assertEqual(event["errno"], 13)
            self.assertEqual(set(event), keys)
            self.assertEqual(event["stage"], "image_config")

    def test_failed_image_prevents_probes(self):
        with patch.object(sys, "argv", ["diagnostic", IMAGE]), \
                patch.object(diag, "docker_api_metadata"), \
                patch.object(diag, "lifecycle", return_value=b"invalid"), \
                patch.object(diag, "run_ingress") as probe, contextlib.redirect_stdout(io.StringIO()):
            with self.assertRaises(RuntimeError):
                diag.main()
            probe.assert_not_called()

    def test_pair_and_cleanup_stop(self):
        for results, expected, calls in (
                ([(False, True, True), (True, True, False)], 0, 2),
                ([(True, True, False)] * 2, 1, 2),
                ([(False, False, True)], None, 1)):
            with patch.object(sys, "argv", ["diagnostic", IMAGE]), \
                    patch.object(diag, "docker_api_metadata"), \
                    patch.object(diag, "check_image"), patch.object(diag, "runner_metadata"), \
                    patch.object(diag, "run_ingress", side_effect=results) as run, \
                    contextlib.redirect_stdout(io.StringIO()):
                if expected is None:
                    with self.assertRaises(RuntimeError):
                        diag.main()
                else:
                    self.assertEqual(diag.main(), expected)
                self.assertEqual(run.call_count, calls)
                self.assertEqual([x.args[1] for x in run.call_args_list], ["local", "json-file"][:calls])
                if calls == 2:
                    self.assertEqual(run.call_args_list[0].args[2:], run.call_args_list[1].args[2:])

    def test_valid_duplicate_nonfinite_and_cap(self):
        raw = encoded([record()])
        for extra in (b'"Id":"' + IMAGE.encode() + b'",', b'"extra":{"x":1,"x":1},',
                      b'"extra":NaN,', b'"extra":Infinity,', b'"extra":1e9999,'):
            self.rejected(raw.replace(b"[{", b"[{" + extra, 1))
        self.checked(raw + b" " * (16384 - len(raw)))
        self.rejected(raw + b" " * (16385 - len(raw)))

    def test_capture_pressure_caps_timeout(self):
        code = "import os; [(os.write(1,b'x'*1024),os.write(2,b'y'*1024)) for _ in range(16)]"
        result = capture([sys.executable, "-c", code], timeout=5)
        self.assertEqual((len(result.stdout), len(result.stderr)), (16384, 16384))
        for fd in (1, 2):
            with self.assertRaises(CaptureLimit):
                capture([sys.executable, "-c", "import os; os.write(%d,b'x'*16385)" % fd], timeout=5)
        with self.assertRaises(CaptureLimit):
            capture([sys.executable, "-c", code], timeout=5, total_cap=32767)
        with self.assertRaises(subprocess.TimeoutExpired):
            capture([sys.executable, "-c", "import time; time.sleep(2)"], timeout=0.1)

    def test_driver_topology_and_pair_argv(self):
        left = smoke.create_args(IMAGE, "name", "lease", "key", "marker", "local")
        right = smoke.create_args(IMAGE, "name", "lease", "key", "marker", "json-file")
        self.assertEqual([(a,b) for a,b in zip(left,right) if a != b], [("local","json-file")])
        with self.assertRaises(RuntimeError):
            smoke.create_args(IMAGE, "name", "lease", "key", "marker", "other")
        for driver in ("local", "json-file"):
            valid = [IMAGE, "none", {}, None, [], 768*1024*1024, 128, driver,
                     {"max-size":"4m","max-file":"1"}, False, False]
            with patch.object(smoke, "inspect_fields", return_value=valid):
                smoke.inspect_topology(CID, IMAGE, driver)
            for index, value in ((7,"other"), (8,{"max-size":"4m","max-file":"1","mode":"non-blocking"})):
                bad = list(valid)
                bad[index] = value
                with patch.object(smoke, "inspect_fields", return_value=bad):
                    with self.assertRaises(RuntimeError):
                        smoke.inspect_topology(CID, IMAGE, driver)

    def test_log_witness(self):
        out, err = b"vf_oci_stdout\n", b"vf_oci_stderr\n"
        smoke.verify_log_streams(out, err, CANARY, True)
        for a,b in ((b"",err),(out,b""),(out+CANARY.encode(),err),(out,b"x"*4194305)):
            with self.assertRaises(RuntimeError):
                smoke.verify_log_streams(a,b,CANARY,True)

    def test_probe_success_and_start_failure_cleanup(self):
        for mode in ("default", "shell", "entrypoint"):
            for start_fails in (False, True):
                def run(args, stage, timeout=30):
                    if stage.endswith("_create"):
                        return CID.encode()
                    if stage.endswith("_start") and start_fails:
                        raise RuntimeError("synthetic start failure")
                    if stage.endswith("_wait"):
                        return b"0"
                    return b""
                state = [CANARY, "created", 1, False] if start_fails else [True, 0, False]
                with patch.object(diag, "named_ids", side_effect=[[], [CID], []]), \
                        patch.object(diag, "inspect_owned") as owned, \
                        patch.object(diag, "inspect_topology") as topology, \
                        patch.object(diag, "inspect_fields", return_value=state), \
                        patch.object(diag, "lifecycle", side_effect=run) as lifecycle, \
                        patch.object(diag.time, "sleep"), contextlib.redirect_stdout(io.StringIO()) as output:
                    self.assertEqual(diag.probe(IMAGE, mode), (not start_fails, True))
                self.assertEqual(owned.call_count, 2)
                topology.assert_called_once_with(CID, IMAGE)
                self.assertIn((["docker", "rm", "-f", CID], mode + "_cleanup_remove"),
                              [x.args for x in lifecycle.call_args_list])
                self.assertNotIn(CANARY, output.getvalue())


    def exercise_f04(self, started, state, paired=False):
        stdout, stderr = io.StringIO(), io.StringIO()

        def run(args, stage, timeout=30):
            if stage == "image_identity":
                return IMAGE.encode()
            if stage == "container_create":
                return CID.encode()
            if stage == "container_start" and not started:
                raise smoke.LifecycleFailure("docker_exit", ("logging",))
            return b""

        with patch.object(smoke, "lifecycle", side_effect=run) as lifecycle, \
                patch.object(smoke, "named_ids", side_effect=[[], [CID], []]) as inventory, \
                patch.object(smoke, "inspect_owned") as owned, \
                patch.object(smoke, "inspect_topology") as topology, \
                patch.object(smoke, "inspect_fields",
                             side_effect=state if isinstance(state, Exception) else None,
                             return_value=state) as inspect, \
                patch.object(smoke, "request") as request, \
                patch.object(sys, "argv", ["diagnostic", IMAGE]), \
                patch.object(diag, "docker_api_metadata"), \
                    patch.object(diag, "check_image"), patch.object(diag, "runner_metadata"), \
                contextlib.redirect_stdout(stdout), contextlib.redirect_stderr(stderr):
            if paired:
                with self.assertRaisesRegex(RuntimeError, "^cleanup uncertain$"):
                    diag.main()
                result = None
            else:
                result = smoke.run_ingress(IMAGE, "local", "key", CANARY, diagnostic=True)
            request.assert_not_called()
        self.assertEqual(inspect.call_count, 1)
        self.assertEqual(owned.call_count, 2)
        topology.assert_called_once_with(CID, IMAGE, "local")
        self.assertEqual(inventory.call_count, 3)
        stages = [call.kwargs.get("stage", call.args[1] if len(call.args) > 1 else None)
                  for call in lifecycle.call_args_list]
        self.assertEqual(stages.count("container_create"), 1)
        self.assertEqual(stages.count("container_start"), 1)
        lifecycle.assert_any_call(["docker", "rm", "-f", CID], "cleanup_remove", timeout=15)
        self.assertNotIn(CANARY, stdout.getvalue())
        self.assertNotIn(CANARY, stderr.getvalue())
        events = [json.loads(line) for line in stdout.getvalue().splitlines()]
        return result, events

    def test_f04_confirmed_local_negative(self):
        for status in ("created", "exited"):
            result, events = self.exercise_f04(False, ["logging driver " + CANARY, status, 1, False, False])
            self.assertEqual(result, (False, True, True))
            self.assertIn({"stage": "cleanup", "result": "pass",
                           "owned_removed": True, "absent_observed": True}, events)

    def test_f04_uncertain_state_blocks_pair_on_both_paths(self):
        invalid = [
            None, [], ["", "created", 1, False],
            [None, "created", 1, False, False],
            [CANARY, None, 1, False, False],
            [CANARY, "unknown", 1, False, False],
            [CANARY, "created", True, False, False],
            [CANARY, "created", -1, False, False],
            [CANARY, "created", 256, False, False],
            [CANARY, "created", 1, None, False],
            [CANARY, "created", 1, False, 0],
            [CANARY, "created", 1, False, True],
            [CANARY, "running", 0, False, False],
            [CANARY, "restarting", 1, False, True],
            [CANARY, "paused", 0, False, True],
            [CANARY, "exited", 137, True, False],
            RuntimeError(CANARY), ValueError(CANARY),
            smoke.LifecycleFailure("docker_exit", ("logging",)),
        ]
        for started in (False, True):
            states = invalid + ([["", "created", 1, False, False],
                                 ["", "exited", 0, False, False],
                                 [CANARY, "running", 0, False, True],
                                 ["", "running", 1, False, True]]
                                if started else [["", "running", 0, False, True]])
            for index, state in enumerate(states):
                with self.subTest(started=started, index=index):
                    result, events = self.exercise_f04(started, state)
                    self.assertEqual(result, (False, False, False))
                    self.assertIn({"stage": "container_state", "result": "fail",
                                   "kind": "unverified_state"}, events)
                    self.assertIn({"stage": "cleanup", "result": "uncertain",
                                   "owned_removed": True, "absent_observed": True}, events)
                    _, paired_events = self.exercise_f04(started, state, paired=True)
                    arms = [e["driver"] for e in paired_events if e["stage"] == "driver_arm"]
                    self.assertEqual(arms, ["local"])
                    self.assertFalse(any(e.get("differential_supported") is True for e in paired_events))

    def test_f04_coherent_running_state(self):
        with patch.object(smoke, "inspect_fields", return_value=["", "running", 0, False, True]), \
                contextlib.redirect_stdout(io.StringIO()):
            self.assertEqual(smoke.state_witness(CID, started=True),
                             {"causes": ["unclassified"], "status": "running",
                              "exit_code": 0, "oom": False, "running": True})


    def test_api_omitted_user_compatibility(self):
        for user in ("", "root", "0"):
            value = record()
            value["Config"]["User"] = user
            self.assertTrue(self.checked(encoded([value]))["root_default"])
        value = record()
        del value["Config"]["User"]
        raw = encoded([value])
        self.assertTrue(self.checked(raw)["root_default"])
        self.assertTrue(self.checked(raw + b" " * (16384 - len(raw)))["root_default"])
        self.rejected(raw + b" " * (16385 - len(raw)))
        for user in (None, 0, False, [], "www-data", "1000", CANARY):
            value["Config"]["User"] = user
            self.rejected(encoded([value]))

    def test_api_fixed_field_reasons(self):
        fixtures = []
        for field in ("Id", "Config", "Entrypoint", "Cmd", "WorkingDir"):
            value = record()
            del (value if field in ("Id", "Config") else value["Config"])[field]
            fixtures.append((encoded([value]), field, "missing", "invalid_json_envelope"))
        for field, value in (("Id", None), ("Config", []), ("Entrypoint", [None]),
                             ("Cmd", [True]), ("WorkingDir", 0), ("User", None)):
            item = record()
            (item if field in ("Id", "Config") else item["Config"])[field] = value
            fixtures.append((encoded([item]), field, "type", "invalid_json_envelope"))
        for field, value in (("Id", CANARY), ("Entrypoint", []), ("Cmd", []),
                             ("WorkingDir", ""), ("User", CANARY)):
            item = record()
            (item if field == "Id" else item["Config"])[field] = value
            fixtures.append((encoded([item]), field, "value", "config_mismatch"))
        fixtures.append((CANARY.encode(), "envelope", "malformed", "invalid_json_envelope"))
        for raw, field, reason, kind in fixtures:
            stdout, stderr = io.StringIO(), io.StringIO()
            with patch.object(diag, "lifecycle", return_value=raw), \
                    contextlib.redirect_stdout(stdout), contextlib.redirect_stderr(stderr):
                with self.assertRaises(RuntimeError):
                    diag.check_image(IMAGE)
            self.assertEqual(json.loads(stdout.getvalue().splitlines()[-1]),
                             {"stage": "image_config", "result": "fail", "kind": kind,
                              "field": field, "reason": reason})
            self.assertNotIn(CANARY, stdout.getvalue() + stderr.getvalue())

    def test_api_version_and_metadata_failure(self):
        output = io.StringIO()
        with patch.object(diag, "lifecycle", side_effect=[b"1.54\n", b"1.54\n"]) as call, \
                contextlib.redirect_stdout(output):
            diag.docker_api_metadata()
        self.assertEqual(json.loads(output.getvalue()),
                         {"stage": "docker_api_metadata", "client_api": "1.54", "server_api": "1.54"})
        self.assertEqual(call.call_count, 2)
        for values in ([CANARY.encode(), b"1.54"], [b"1.54", b"\xff"]):
            output = io.StringIO()
            with patch.object(diag, "lifecycle", side_effect=values), \
                    contextlib.redirect_stdout(output), contextlib.redirect_stderr(output):
                with self.assertRaises(RuntimeError):
                    diag.docker_api_metadata()
            self.assertEqual(json.loads(output.getvalue()),
                             {"stage": "docker_api_metadata", "result": "fail",
                              "reason": "unverified_version"})
        output = io.StringIO()
        with patch.object(sys, "argv", ["diagnostic", IMAGE]), \
                patch.object(diag, "docker_api_metadata") as api, \
                patch.object(diag, "check_image") as image, \
                patch.object(diag, "runner_metadata", side_effect=ValueError(CANARY)), \
                patch.object(diag, "run_ingress") as run, contextlib.redirect_stdout(output):
            with self.assertRaises(RuntimeError):
                diag.main()
            api.assert_called_once_with()
            image.assert_called_once_with(IMAGE)
            run.assert_not_called()
        self.assertEqual(json.loads(output.getvalue()),
                         {"stage": "runner_metadata", "result": "fail", "reason": "unverified_metadata"})


if __name__ == "__main__":
    unittest.main()
