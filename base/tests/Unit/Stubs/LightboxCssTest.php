<?php

declare(strict_types=1);

it('stacks the lightbox close button above the image', function () {
    $css = file_get_contents(__DIR__.'/../../../stubs/synapps/resources/css/synapse-components.css');

    preg_match('/^\.syn-lightbox-close \{(.*?)\}/ms', $css, $close);

    // Images are position: relative (the image placeholder, 3.10.3) and come after the close button, so a
    // button without a z-index lost its overlapping corner to the image: painted later, in document order.
    expect($css)->toMatch('/^\s*img \{\s*position: relative;/m')
        ->and($close[1])->toMatch('/(^|\s)z-\d+(\s|;|$)/');
});
