<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Create XP GUM badge</title>
<style>
  :root { --teal: #00a5c0; --teal-dark: #00879d; --orange: #ec7a24; }
  * { box-sizing: border-box; }
  body {
    margin: 0; min-height: 100vh; display: flex; flex-direction: column;
    align-items: center; justify-content: center; gap: 20px;
    background: var(--teal); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    padding: 16px;
  }
  .card {
    background: #fff; border-radius: 16px; padding: 32px; width: 100%; max-width: 420px;
    box-shadow: 0 10px 30px rgba(0,0,0,.15);
  }
  h1 { margin: 0 0 4px; font-size: 24px; color: #0d3b44; }
  p.sub { margin: 0 0 24px; color: #5b6b70; font-size: 14px; }
  label { display: block; font-weight: 600; font-size: 14px; color: #0d3b44; margin: 0 0 6px; }
  label span { font-weight: 400; color: #7a8a8f; }
  input[type=text] {
    width: 100%; padding: 12px 14px; font-size: 18px; border: 2px solid #d5e3e6;
    border-radius: 10px; margin-bottom: 18px; outline: none;
  }
  input[type=text]:focus { border-color: var(--teal); }
  button {
    width: 100%; padding: 14px; font-size: 18px; font-weight: 700; color: #fff;
    background: var(--orange); border: 0; border-radius: 10px; cursor: pointer;
  }
  button:hover { filter: brightness(.95); }
  footer { color: #fff; font-size: 14px; opacity: .9; }
</style>
</head>
<body>
  <form class="card" action="badge.php" method="get">
    <h1>Create XP GUM badge</h1>
    <p class="sub">Fill in the name and press Download PDF.</p>

    <label for="first">First name</label>
    <input type="text" id="first" name="first" required autofocus autocomplete="off">

    <label for="last">Last name</label>
    <input type="text" id="last" name="last" required autocomplete="off">

    <label for="nick">3rd line <span>(optional)</span></label>
    <input type="text" id="nick" name="nick" autocomplete="off">

    <input type="hidden" name="download" value="1">
    <button type="submit">Download PDF</button>
  </form>
  <footer>Created by Crosspoint Church</footer>
</body>
</html>
