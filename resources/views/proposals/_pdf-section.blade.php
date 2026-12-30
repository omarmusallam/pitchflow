<div class="section">
    <div class="section-type">{{ $pdfText->render($section->typeLabel(), $width, 9, true) }}</div>
    <h2 class="section-title">{{ $pdfText->render($section->title, $width, 20, true) }}</h2>
    <div class="section-content">{{ $pdfText->render($section->content, $width, 11) }}</div>
</div>
