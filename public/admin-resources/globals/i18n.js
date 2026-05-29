/**
 * ValPress i18n helper for JavaScript
 */
( function () {
    window.ValPressTranslations = window.ValPressTranslations || {};

    /**
     * Translate a string
     * @param {string} text
     * @param {Object} replacements
     * @returns {string}
     */
    window.__ = function (text, replacements = {}) {
        let translated = window.ValPressTranslations[text] || text;

        for ( const [key, value] of Object.entries( replacements ) ) {
            translated = translated.replace( ':' + key, value );
        }

        return translated;
    };
} )();
