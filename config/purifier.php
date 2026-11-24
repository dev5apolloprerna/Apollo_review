<?php

/* HTML sanitiser for CMS/blog/policy rich text (mews/purifier). Scripts, iframes, event handlers and styles are stripped. */
return [
    'encoding' => 'UTF-8',
    'finalize' => true,
    'ignoreNonStrings' => false,
    'cachePath' => storage_path('app/purifier'),
    'cacheFileMode' => 0755,
    'settings' => [
        'default' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'HTML.Allowed' => 'h2,h3,h4,p,br,b,strong,i,em,u,ul,ol,li,a[href|title|target|rel],blockquote,code,pre,table,thead,tbody,tr,th,td,img[src|alt|width|height],hr,span',
            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => true,
            'Attr.AllowedFrameTargets' => ['_blank'],
            'HTML.TargetNoopener' => true,
            'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true],
        ],
    ],
];
