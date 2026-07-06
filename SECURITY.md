# Security Policy

## Supported versions

Panulat currently supports the latest tagged `0.x` release line.

## Reporting a vulnerability

Please report suspected security issues privately to the project maintainer instead of opening a public issue with exploit details.

Include:

- affected package (`blcklab/panulat-core`, `blcklab/panulat-jwt`, or `blcklab/panulat`)
- affected version or commit
- clear reproduction steps
- impact and suggested mitigation, if known

## Production safety

Use a strong `JWT_SECRET` in production. Panulat JWT refuses weak default production secrets through its service provider.
