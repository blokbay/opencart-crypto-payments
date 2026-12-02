# Blokbay – Decentralized Crypto Payment Gateway for OpenCart (USDT, USDC)

> **Decentralized crypto payment gateway** by [Blokbay](https://blokbay.com/crypto-payment-gateway): non-custodial, each payment is settled on the blockchain and goes straight to your own wallet, never to a Blokbay wallet. The 1% fee is withheld in the same transaction.

Accept USDT, USDC, ETH, BTC and SOL in your OpenCart shop. The customer pays on the Blokbay payment page and the funds go straight to
your own wallet: no custody, no frozen funds, no waiting for a payout. 1% of the paid price is withheld automatically, no fixed costs.
You remain responsible for your shop and for your obligations towards your customers. Author: Blokbay. License: MIT.

Coins and networks on the payment page: USDT and USDC on Ethereum, BNB Smart Chain, Arbitrum, Polygon and Solana; USDC on Base; ETH on
Ethereum, Base and Arbitrum; SOL on Solana; Bitcoin. The customer pays from a connected wallet, or by address and QR code from any wallet
or exchange, and can change coin and network before paying.

Two packages:
- OpenCart 4.0.2.x and 4.1.x: `blokbay.ocmod.zip` (keep this exact file name: OpenCart 4 takes the extension code from it).
- OpenCart 3.0.x: `blokbay-opencart3.ocmod.zip`.

Languages: English, Italian, Arabic, Turkish, Russian (folders en-gb, it-it, ar, tr-tr, ru-ru: the texts appear when the shop has that language pack).

## Setup
1. Open a free account on https://blokbay.com, add your wallet, then open "Payments from your site".
2. Extensions > Installer: upload the zip (OpenCart 4: then click Install next to "Blokbay crypto payments").
3. Extensions > Extensions > Payments: install "Blokbay crypto payments" and edit it.
4. Click **Connect with Blokbay**: sign in to Blokbay, confirm your wallet and come back; keys, webhook and method are set up for you (or start with just a wallet address and an email). Done. To set the keys by hand instead, in Advanced settings:
   paste the secret API key (sk_live_...), the webhook signing secret (whsec_...) and, optionally, the account (pk_live_...).
   Choose the order statuses (defaults: Pending while waiting, Processing when paid, Expired when the payment expires) and enable it.
5. In the Blokbay dashboard set the webhook URL shown in the settings and send the test event (the shop answers "pong"):
   - OpenCart 4: `https://YOUR-SHOP/index.php?route=extension/blokbay/payment/blokbay.webhook`
   - OpenCart 3: `https://YOUR-SHOP/index.php?route=extension/payment/blokbay/webhook`

The method appears when the currency selected by the customer is USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD or AED: the order total is sent in that currency and the customer pays in crypto at the current exchange rate. For other currencies the method is hidden and the settings page shows a notice if the default currency is not accepted. Bitcoin is available from the equivalent of 100 USD; the other coins from the equivalent of 1 USD.

## How it works
- "Pay with crypto" creates a Blokbay payment (Idempotency-Key unique to the shop, order and attempt) and opens the payment page.
  If the payment cannot be created (wrong key, network), nothing changes: the customer sees a message and keeps the cart.
- When paid, Blokbay sends a signed `payment.paid` webhook (HMAC-SHA256, 5-minute tolerance) and the order moves to the paid status once,
  even if the same event arrives twice. When the customer comes back, the extension also asks Blokbay for the status.
- `payment.expired` changes the order only if it is the latest payment of an order that is still waiting.

---

## Test mode

In the Blokbay dashboard ([Payments on your site](https://blokbay.com/dashboard/gateway)) turn on Test mode. It is off by default and turns off on its own after 24 hours. While it is on, the payments your site creates are test payments: the payment page says TEST, shows no address or QR code and has a "Simulate payment" button, which sends your site the usual payment.paid webhook with "test": true. No money moves and no fee is charged.

Warning: while test mode is on, real orders on your site can also be marked as paid without any payment. Turn it off before you go back to real sales.

A real payment of 1 USD with USDC on Polygon or Base also stays available, for a few cents of network fee.

## Italiano
Accetta USDT, USDC, ETH, BTC e SOL nel tuo negozio OpenCart: il cliente paga sulla pagina di pagamento di Blokbay e i fondi vanno direttamente
nel tuo wallet, senza custodia. L'1% del prezzo pagato è trattenuto in automatico, nessun costo fisso. Installazione: Estensioni > Installatore
(carica lo zip), poi Estensioni > Estensioni > Pagamenti > Blokbay; inserisci chiave segreta, segreto del webhook e, se vuoi, l'account;
nel pannello Blokbay imposta l'URL del webhook mostrato nelle impostazioni. Ordini in USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD o AED.
Monete e reti: USDT e USDC su Ethereum, BNB Smart Chain, Arbitrum, Polygon e Solana; USDC su Base; ETH su Ethereum, Base e Arbitrum;
SOL su Solana; Bitcoin. Il cliente paga con il wallet collegato, oppure con indirizzo e QR code da qualsiasi wallet o exchange.

## Changelog
- 1.3.0: "Connect with Blokbay" in one click (sign in, confirm the wallet, keys and webhook set up for you, method enabled), wallet-only start with an email, status panel (keys, wallet, payment notifications, last payment), only the coins the account can receive at checkout, help for who has no wallet. Saved keys keep working.
- 1.2.0: updated texts (USDT, USDC, ETH, BTC and SOL; payment from a wallet or an exchange). No change to how the extension works.
- 1.1.0: order currencies USD, EUR, GBP, CHF, JPY, CAD, AUD, SGD, HKD and AED.
