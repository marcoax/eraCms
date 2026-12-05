---
paths:
  - 'app/eraCms/Admin/Controllers/Ajax*.php'
---

# Admin Controllers

## Single-action admin upload controllers are invokable
Admin upload controllers that expose exactly one endpoint use __invoke() and are routed directly to the controller class. Multi-action upload controllers keep explicit methods and are not split opportunistically.
