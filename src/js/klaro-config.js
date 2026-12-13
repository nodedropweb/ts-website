window.klaroConfig = {
    version: 1,
    elementID: 'klaro',
    storageMethod: 'cookie',
    cookieName: 'tswebsite_klaro',
    cookieExpiresAfterDays: 365,
    mustConsent: false,
    acceptAll: true,
    hideDeclineAll: false,
    // the texts come from the translation files, see private/locales and body.latte
    lang: 'tsw',
    translations: {
        zz: { privacyPolicyUrl: 'datenschutz' },
        tsw: window.tswConsentTexts || {}
    },
    services: [
        {
            name: 'youtube',
            title: 'YouTube',
            purposes: ['media'],
            cookies: [
                [/^VISITOR_INFO/, '/', '.youtube.com'],
                [/^YSC/, '/', '.youtube.com'],
                [/^yt-remote/, '/', '.youtube.com']
            ]
        },
        {
            name: 'vimeo',
            title: 'Vimeo',
            purposes: ['media'],
            cookies: [
                [/^vuid/, '/', '.vimeo.com']
            ]
        }
    ]
};

/* Footer link: consent can be withdrawn at any time */
document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-consent-settings]')) return
    event.preventDefault()
    if (window.klaro) window.klaro.show(window.klaroConfig, true)
})
