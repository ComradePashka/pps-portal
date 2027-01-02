# 0028: A small shop of our own with replaceable payment providers

**Status:** Accepted. **Type:** Decision. Builds on 0013 and 0019.

**Context.** Most items are unique, prices are in US dollars, and the business is in Laos. [Stripe does not list Laos](https://stripe.com/global). [PayPal's country list](https://developer.paypal.com/reference/country-codes) includes it, but that does not confirm that a Lao account can receive payments.

**Decision.** Products, stock and orders are in our database. Payment goes through an adapter, and the same payment methods serve orders and [donations](0030-crowdfunding.md). There are two adapters: PayPal, and manual payment for banks, crypto and cash. Every adapter says whether it can check a payment itself. If it can, unfinished payments are checked every five minutes; if not, the owner confirms them. Placing an order reserves the stock.

**Consequences.** The shop works without any provider. An unpaid order holds a unique item for up to 72 hours. A PayPal payment is completed even if the customer approves it and closes the browser, without a webhook or public address. Crypto and bank payments still need the owner; a crypto adapter with its own check can be added without changing orders or donations.
