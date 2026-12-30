# 0028: A small shop of our own with replaceable payment providers

**Status:** Proposed. **Type:** Decision. Builds on 0013 and 0019.

**Context.** Most items are unique, prices are in US dollars, and the business is in Laos. [Stripe does not list Laos](https://stripe.com/global). [PayPal's country list](https://developer.paypal.com/reference/country-codes) includes it, but that does not confirm that a Lao account can receive payments.

**Decision.** Products, stock and orders are in our database. Payment goes through an adapter: manual payment first, and PayPal as the first online provider. Placing an order reserves the stock.

**Consequences.** The shop works without any provider. An unpaid order holds a unique item for up to 72 hours. If a PayPal customer pays and closes the browser before returning, the payment is not captured; a webhook would solve this once there is a public address.
