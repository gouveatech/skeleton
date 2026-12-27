<?php

declare(strict_types=1);

/** @var \GouveaTech\Mvc\View\RenderContext $context */
$name = $context->get('applicationName');
$name = is_string($name) ? $name : '';
$context->section('title', $context->text($name));
?>
<h1><?= $context->text($name) ?></h1>
<p>The application is running.</p>
<ul>
    <li>Routes: <code>routes/web.php</code></li>
    <li>Controllers: <code>app/Http/Controllers</code></li>
    <li>This page: <code>resources/views/pages/home.php</code></li>
    <li>Health check: <a href="/health"><code>/health</code></a></li>
</ul>
