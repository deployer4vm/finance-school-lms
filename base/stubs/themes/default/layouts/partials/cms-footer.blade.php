{{-- CMS: footer menu --}}
<x-cms::menu :position="'footer'" />
{{-- CMS: reopen the cookie consent banner (renders only when consent is required) --}}
<x-cms::cookie-settings-link />
