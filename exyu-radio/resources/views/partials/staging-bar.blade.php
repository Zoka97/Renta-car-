@if (is_staging())
    <div role="status" style="position:relative;z-index:60;background:repeating-linear-gradient(45deg,#facc15 0 14px,#eab308 14px 28px);color:#111;font:600 13px/1.4 system-ui,sans-serif;text-align:center;padding:6px 12px">
        {{ app()->getLocale() === 'en' ? 'TEST ENVIRONMENT (staging) – changes here do not affect the live site. No emails are sent, AI agents are off, the site is hidden from search engines.' : 'TESTNO OKRUŽENJE (staging) – izmene ovde ne utiču na pravi sajt. Emailovi se ne šalju, AI agenti ne rade, sajt je skriven od pretraživača.' }}
    </div>
@endif
