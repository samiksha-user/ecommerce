<?php $esewa = app('Webkul\Esewa\Payment\Esewa'); ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ trans('esewa::app.redirect-title') }}</title>
</head>
<body>
    {{ trans('esewa::app.redirect-message') }}

    <form action="{{ $esewa->getFormUrl() }}" id="esewa_checkout" method="POST">
        @foreach ($esewa->getFormFields() as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
        @endforeach

        <input
            type="submit"
            value="{{ trans('esewa::app.redirect-button') }}"
        />
    </form>

    <script type="text/javascript">
        document.getElementById("esewa_checkout").submit();
    </script>
</body>
</html>
