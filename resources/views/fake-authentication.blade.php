<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>3-D Secure (fake gateway)</title>
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: ui-sans-serif, system-ui, sans-serif; background: #fff; color: #171717; }
            main { max-width: 24rem; padding: 2rem; text-align: center; }
            p { color: #525252; font-size: .875rem; }
            button { margin: .25rem; padding: .5rem 1rem; border-radius: .375rem; border: 1px solid #d4d4d4; background: #fff; font: inherit; cursor: pointer; }
            button[data-status="SUCCESS"] { background: #171717; border-color: #171717; color: #fff; }
        </style>
    </head>
    <body>
        <main>
            <h1>3-D Secure</h1>
            <p>Fake gateway challenge for order {{ $order->getKey() }}. No bank is contacted.</p>
            <button type="button" data-status="SUCCESS">Authenticate</button>
            <button type="button" data-status="FAILED">Fail</button>
        </main>
        <script>
            document.querySelectorAll('button[data-status]').forEach(function (button) {
                button.addEventListener('click', function () {
                    window.parent.postMessage(JSON.stringify({
                        Status: button.dataset.status,
                        AuthenticationId: button.dataset.status === 'SUCCESS' ? @json($authenticationId) : null,
                    }), window.location.origin);
                });
            });
        </script>
    </body>
</html>
