<template>
    <div>
        <trumbowyg v-if="ready" :id="id" v-model="val" :name="name" :config="config"></trumbowyg>
    </div>
</template>

<script>
import jQuery from 'jquery';
import trumbowyg from 'vue-trumbowyg';
import 'trumbowyg/dist/ui/trumbowyg.css';
import { strip } from '../../../filters/string';

// Languages that Trumbowyg names differently than Bolt does
const langAliases = { nn: 'nb', uk: 'ua' };

// Loads the Trumbowyg translation for a Bolt locale (`pt_BR` -> `pt_br`, `nl_BE` -> `nl`) and
// returns its name, or 'en', which is built in, when there is none.
async function loadLang(locale) {
    if (locale === 'en') {
        return 'en';
    }

    const code = locale.toLowerCase().replace('-', '_');

    for (const candidate of [code, code.split('_')[0]]) {
        const lang = langAliases[candidate] ?? candidate;

        try {
            await import(/* webpackChunkName: "trumbowyg-lang-[request]" */ `trumbowyg/dist/langs/${lang}.min.js`);
        } catch {
            continue;
        }

        // Trumbowyg's `my` file registers itself under another name
        if (jQuery.trumbowyg.langs[lang]) {
            // The text direction belongs to the content, not to the backend language
            delete jQuery.trumbowyg.langs[lang]._dir;

            return lang;
        }
    }

    return 'en';
}

export default {
    name: 'EditorHtml',
    components: {
        trumbowyg,
    },
    props: {
        value: String,
        label: String,
        name: String,
        id: String,
        locale: {
            type: String,
            default: 'en',
        },
    },
    data: () => {
        return {
            ready: false,
            val: null,
            config: {
                btns: [
                    // ['undo', 'redo'],
                    ['formatting'],
                    ['strong', 'em', 'del'],
                    ['link'],
                    ['insertImage'],
                    ['justifyLeft', 'justifyCenter', 'justifyRight'],
                    ['unorderedList', 'orderedList'],
                    ['horizontalRule'],
                    ['removeformat'],
                    ['fullscreen'],
                    ['viewHTML'],
                ],
            },
        };
    },
    async created() {
        // Trumbowyg reads its language only when it initialises
        this.config.lang = await loadLang(this.locale);
        this.ready = true;
    },
    mounted() {
        this.val = strip(this.value);
    },
};
</script>
