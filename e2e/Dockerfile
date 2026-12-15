# The official images of Mautic 2 end at 2.13: newer releases are unpacked over it (same entrypoint, PHP 7.0).
FROM alpine:3 AS release
ARG MAUTIC_VERSION
ARG MAUTIC_SHA256
ADD https://github.com/mautic/mautic/releases/download/${MAUTIC_VERSION}/${MAUTIC_VERSION}.zip /mautic.zip
RUN echo "${MAUTIC_SHA256}  /mautic.zip" | sha256sum -c - && unzip -q /mautic.zip -d /mautic

FROM mautic/mautic:2.13-apache
RUN rm -rf /usr/src/mautic
COPY --from=release --chown=www-data:www-data /mautic /usr/src/mautic
