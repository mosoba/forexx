
FXLink - Demo Forex Comparison Site (Minimal)
--------------------------------------------

How to run (requires PHP 7+):

  1. Unzip forex_site.zip to a folder.
  2. In terminal run:
       php -S localhost:8000 -t forex_site
  3. Open http://localhost:8000 in your browser.

Notes:
  - This is a demo, file-based implementation using JSON files (data/bureaus.json).
  - Payment flow is simulated (exchange.php). Replace with real M-Pesa/Flutterwave integration.
  - Admin area is unprotected for demo purposes. Add authentication for production.
