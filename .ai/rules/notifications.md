---
paths:
  - 'app/**/Notifications/**'
---

# Notifications

## Every notification implements ShouldQueue
Every notification must `implements ShouldQueue` and `use Queueable`, with no exception. The connection alone decides the delivery mode: production runs `QUEUE_CONNECTION=sync`, so a queued notification is dispatched in-process, exactly like an unqueued one. Leaving `ShouldQueue` off buys nothing and only makes the class the odd one out.

Consequence to keep in mind: moving a deployment to `database` or `redis` without a running worker silently stops every mail. That is a deployment decision, not a per-class one.

Locked by `test_every_notification_is_queued` in `tests/Unit/NotificationComplianceTest.php`.

## Notifications live in their domain
A notification goes in `app/eraCms/Domain/<Domain>/Notifications`, next to the action or model that sends it (`Domain/Store/Notifications/NewOrderNotification`, `Domain/User/Notifications/UserResetPasswordNotification`). Never in a top-level `app/eraCms/Notifications` folder: the last one was emptied and removed.
