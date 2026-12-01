import Vue from 'vue'
import NcActions from '@nextcloud/vue/components/NcActions'
import NcActionButton from '@nextcloud/vue/components/NcActionButton'
import NcButton from '@nextcloud/vue/components/NcButton'

window.ShiRE.mountReviewActions = function (element, valid, choose, report, options = {}) {
    const appName = 'ShiRE'
    const vm = new Vue({
        data: () => ({busy: false}),
        render(h) {
            const action = (label, choice) => h(NcActionButton, {
                props: {disabled: this.busy || (options.createDisabled && !choice.startsWith('cancel-'))}, on: {click: () => choose(choice)},
            }, [label])
            const menu = (label, children) => h(NcActions, {
                props: {menuName: label, forceMenu: true, disabled: this.busy, placement: 'bottom-start'},
            }, children)
            return h('div', {class: 'myx-review-actions'}, [
                valid && options.pdfEnabled ? h(NcButton, {props: {disabled: this.busy}, on: {click: () => choose('pdf')}}, ['PDF-Erstellung erneut starten']) : null,
                valid ? menu('speichern…', [
                    action('… und ' + appName + ' schließen', 'accept-close'),
                    action('… und neue Rechnung erstellen', 'accept-new'),
                ]) : null,
                menu('abbrechen', [
                    action(appName + ' schließen', 'cancel-close'),
                    action('erstelle neue Rechnung', 'cancel-new'),
                ]),
                report ? h(NcButton, {props: {disabled: this.busy}, on: {click: report}}, ['Bericht als PDF speichern']) : null,
            ])
        },
    }).$mount(element)
    return {setBusy: value => { vm.busy = value }, destroy: () => { vm.$destroy(); vm.$el.remove() }}
}

window.ShiRE.mountFinishedActions = function (element, start, close, save, saveLabel = 'PDF speichern') {
    return new Vue({
        render(h) {
            return h('div', {class: 'myx-review-actions'}, [
                save ? h(NcButton, {on: {click: save}}, [saveLabel]) : null,
                h(NcButton, {on: {click: start}}, ['weitere Rechnung']),
                h(NcButton, {on: {click: close}}, ['ShiRE schließen']),
            ])
        },
    }).$mount(element)
}
