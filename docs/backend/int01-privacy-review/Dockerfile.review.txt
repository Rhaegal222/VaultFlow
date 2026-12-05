# Approved base digest + exact signed Debian package versions required.
ARG PYTHON_IMAGE
FROM ${PYTHON_IMAGE} AS base
ARG PYTHON_IMAGE
ARG GIT_VERSION
ARG OPENSSL_VERSION
ARG CA_CERTIFICATES_VERSION
RUN test -n "$GIT_VERSION" && test -n "$OPENSSL_VERSION" && test -n "$CA_CERTIFICATES_VERSION" \
    && printf '%s\n' "$PYTHON_IMAGE" | grep -Eq '@sha256:[0-9a-f]{64}$' \
    && apt-get update \
    && apt-get install -y --no-install-recommends "git=$GIT_VERSION" "openssl=$OPENSSL_VERSION" "ca-certificates=$CA_CERTIFICATES_VERSION" \
    && rm -rf /var/lib/apt/lists/* \
    && groupadd -g 12100 verifier-ipc \
    && for uid in 12101 12102 12103 12104 12105 12106; do useradd -u "$uid" -g 12100 -M -s /usr/sbin/nologin "verifier-$uid"; done
WORKDIR /app
RUN dpkg-query -W -f='${Package}\t${Version}\n' | LC_ALL=C sort > /app/apt-inventory.txt \
    && printf '%s\n' "$PYTHON_IMAGE" > /app/build-base.txt
COPY --chown=0:0 auth.py events.py gitops.py scanner.py /app/
COPY --chown=0:0 policy /app/policy
COPY --chown=0:0 v2 /app/v2
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
FROM base AS tests
COPY --chown=0:0 broker.py worker.py test_verifier.py test_v2.py /app/
RUN python3 -B -m unittest -v test_verifier test_v2 \
    && cd /app/policy && python3 -B -m unittest -v test_prevent_private_paths \
    && touch /passed
FROM base AS runtime
COPY --from=tests /passed /app/synthetic-tests-passed
RUN rm -f /app/policy/test_prevent_private_paths.py \
    && chmod -R a-w /app
USER 12101:12100
CMD ["python3","-B","-m","v2.service","broker"]
