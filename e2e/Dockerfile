# The only official image of Mautic 4 is 4.4: other releases are unpacked over it (same entrypoint, PHP 7.4).
FROM alpine:3 AS release
ARG MAUTIC_VERSION
ARG MAUTIC_SHA256
ADD https://github.com/mautic/mautic/releases/download/${MAUTIC_VERSION}/${MAUTIC_VERSION}.zip /mautic.zip
RUN echo "${MAUTIC_SHA256}  /mautic.zip" | sha256sum -c - && unzip -q /mautic.zip -d /mautic

FROM mautic/mautic:v4-apache
RUN rm -rf /usr/src/mautic
COPY --from=release --chown=www-data:www-data /mautic /usr/src/mautic
