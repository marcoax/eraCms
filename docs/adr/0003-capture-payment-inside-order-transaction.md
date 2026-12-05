# ADR-0003: Capture online payments inside the order transaction

## Status

Accepted — 2026-10-03

## Context

The PayPal return captured the payment first and placed the Order afterwards
. Anything that made `CreateOrderAction` fail after the capture — a shipping
refusal, a database error — left the customer charged with no Order. The captured amount
was never compared with the Checkout Quote either: a coupon spent between the creation of
the PayPal order and the capture let the customer pay the discounted total while the Order
was placed at full price.

`CreateOrderAction` already locks the Cart and its coupon and rejects a Quote total that
differs from `$quotedTotal`. The missing piece was ordering: the charge happened
outside that guarded section.

Two alternatives were rejected:

- **Verify, capture, then place, refunding on failure.** Keeps the capture outside the
  transaction and needs an automatic refund path for the window that remains.
- **Place an unpaid Order before redirecting to PayPal.** Closes the window, but introduces
  unpaid PayPal Orders and a cancel flow to manage them.

## Decision

The capture runs inside the `CreateOrderAction` transaction, after the Quote checks and
before the Order is written. `execute()` takes an optional capture closure that performs the
charge and returns the attributes of the local `Payment`; if it throws, the transaction rolls
back and nothing is placed.

Everything that can be read without the lock happens before it: the gateway order is fetched,
its status and its Cart reference are checked, and its amount is passed as `$quotedTotal`, so
the existing Quote check decides whether the charge may happen.

## Consequences

- A Quote that changed — including a coupon spent meanwhile — stops placement before the
  customer is charged. Three windows remain where a successful capture leaves no Order: a
  commit failing after it (logged with Cart, gateway order, transaction and amount), a
  capture response timing out — `srmklive/paypal` returns an error array instead of
  throwing, so the return treats it as a refusal — and the process dying before the commit.
  The PayPal webhook alerts the shop's order address to every such Orphan Capture
  ten minutes after it, for a manual refund.
- One HTTP call to the gateway runs while the Cart and coupon rows are locked. The lock
  covers only that Cart and coupon, so the cost is accepted.
- Every online payment method must support separate authorisation and capture. Stripe fits
  only with `capture_method=manual` on the PaymentIntent or Checkout Session: the return
  reads the PaymentIntent (amount, `metadata.cart_token`) before the lock and the closure
  calls `paymentIntents->capture()`. Automatic capture charges in the customer's browser
  before the server knows, and would reopen the problem this decision closes.
- The closure is the gateway seam. Extract a `PaymentCapture` interface only once a second
  gateway shows what the closures actually share.
