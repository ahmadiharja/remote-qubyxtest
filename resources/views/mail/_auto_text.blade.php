@php
    /* Generic plain-text alternative: re-render the HTML view with the same data, then strip to clean text.
       Makes every notification multipart/alternative (HTML + text) for better deliverability. */
    $autoData = [];
    foreach (get_defined_vars() as $autoK => $autoV) {
        if (str_starts_with($autoK, '__')) { continue; }
        if (in_array($autoK, ['app', 'errors', 'autoTextHtmlView', 'loop', 'component', 'attributes', 'slot', 'autoData', 'autoK', 'autoV'], true)) { continue; }
        $autoData[$autoK] = $autoV;
    }

    $autoHtml = '';
    try {
        if (!empty($autoTextHtmlView)) {
            $autoHtml = view($autoTextHtmlView, $autoData)->render();
        }
    } catch (\Throwable $e) {
        $autoHtml = '';
    }

    $autoHtml = preg_replace('#<(head|style|script|title)\b[^>]*>.*?</\1>#is', ' ', $autoHtml);
    $autoHtml = preg_replace('#<(br|hr)\s*/?>#i', "\n", $autoHtml);
    $autoHtml = preg_replace('#</(p|div|tr|h[1-6]|li|table|td|th)>#i', "\n", $autoHtml);
    $autoText = html_entity_decode(strip_tags($autoHtml), ENT_QUOTES | ENT_HTML5);
    $autoText = str_replace("\r", '', $autoText);
    $autoText = preg_replace('/[ \t]+/', ' ', $autoText);
    $autoText = preg_replace('/ *\n */', "\n", $autoText);
    $autoText = preg_replace('/\n{3,}/', "\n\n", $autoText);
    $autoText = trim($autoText);

    if ($autoText === '') {
        $autoText = config('app.name', 'Remote Display') . ' notification. Please view this email in an HTML-capable email client.';
    }

    echo $autoText;
@endphp
