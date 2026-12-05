# The owner must supply an independently approved immutable base digest.
ARG PYTHON_IMAGE
FROM ${PYTHON_IMAGE}
RUN apt-get update && apt-get install -y --no-install-recommends git openssl ca-certificates \
    && rm -rf /var/lib/apt/lists/* \
    && groupadd -g 10001 verifier && useradd -u 10001 -g 10001 -M -s /usr/sbin/nologin verifier
WORKDIR /app
COPY --chown=0:0 auth.py events.py broker.py gitops.py scanner.py worker.py test_verifier.py /app/
COPY --chown=0:0 policy /app/policy
RUN chmod -R a-w /app && python3 -B -m unittest -v test_verifier \
    && cd /app/policy && python3 -B -m unittest -v test_prevent_private_paths
USER 10001:10001
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
CMD ["python3","-B","broker.py"]
