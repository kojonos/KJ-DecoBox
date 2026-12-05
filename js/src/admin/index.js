import Extend from 'flarum/common/extenders';
import app from 'flarum/admin/app';
import ExtensionPage from 'flarum/admin/components/ExtensionPage';
import Button from 'flarum/common/components/Button';

import { EditorView, basicSetup } from 'codemirror';
import { css } from '@codemirror/lang-css';
import { oneDark } from '@codemirror/theme-one-dark';

const designs = [
    { file: 'forum.less', title: 'decobox.admin.forum_design', icon: 'fas fa-palette' },
    { file: 'media.less', title: 'decobox.admin.media_design', icon: 'fas fa-mobile-alt' },
    { file: 'dark.less', title: 'decobox.admin.dark_mode', icon: 'fas fa-moon' },
    { file: 'storage.less', title: 'decobox.admin.storage', icon: 'fas fa-archive' }
];

class DecoBoxPage extends ExtensionPage {

    oninit(vnode) {
        super.oninit(vnode);

        this.active = 'forum.less';
        this.files = {};
        this.loading = false;
        this.saving = false;
        this.error = '';
        this.message = '';

        this.loadCss();
    }

    loadCss() {
        const file = this.active;

        this.error = '';
        this.message = '';

        if (this.files[file]) return;

        this.loading = true;

        app.request({
            method: 'GET',
            url: app.forum.attribute('apiUrl') +
                '/decobox?file=' + encodeURIComponent(file)
        }).then(response => {
            this.files[file] = {
                code: response.css,
                original: response.css
            };
        }).catch(() => {
            this.error = app.translator.trans('decobox.admin.load_error');
        }).finally(() => {
            this.loading = false;
            m.redraw();
        });
    }

    selectDesign(file) {
        if (this.loading || this.saving) return;

        this.active = file;
        this.loadCss();
    }

    saveCss() {
        const file = this.active;
        const data = this.files[file];

        if (!data || this.saving) return;

        this.saving = true;
        this.error = '';
        this.message = '';

        const code = data.code;

        app.request({
            method: 'POST',
            url: app.forum.attribute('apiUrl') + '/decobox',
            body: {
                file: file,
                css: code,
                original: data.original
            }
        }).then(() => {
            data.original = code;
            this.message = app.translator.trans('decobox.admin.saved');

            clearTimeout(this.messageTimer);

            this.messageTimer = setTimeout(() => {
                this.message = '';
                m.redraw();
            }, 3000);
        }).catch(error => {
            this.error =
                (error.response?.errors?.[0]?.detail?.startsWith('decobox.admin.errors.')
                    ? app.translator.trans(error.response.errors[0].detail)
                    : error.response?.errors?.[0]?.detail) ||
                app.translator.trans('decobox.admin.save_error');
        }).finally(() => {
            this.saving = false;
            m.redraw();
        });
    }

    resizeEditor() {
        const container = this.editorContainer;

        if (!container || !container.isConnected) return;

        const top = container.getBoundingClientRect().top;
        const height = Math.max(100, window.innerHeight - top - 75);

        container.style.height = height + 'px';
    }

    onremove(vnode) {
        clearTimeout(this.messageTimer);

        if (this.resizeHandler) {
            window.removeEventListener('resize', this.resizeHandler);
        }

        super.onremove(vnode);
    }

    content() {
        const file = this.active;
        const data = this.files[file];

        return m('.container.DecoBoxAdmin', [

            m('.DecoBoxNavigation', {
                style: {
                    display: 'flex',
                    flexWrap: 'wrap',
                    gap: '8px',
                    marginBottom: '10px'
                }
            }, designs.map(design => {

                const entry = this.files[design.file];
                const changed = entry && entry.code !== entry.original;

                return Button.component({
                    className: 'Button' +
                        (file === design.file ? ' Button--primary' : ''),
                    icon: design.icon,
                    disabled: this.loading || this.saving,
                    onclick: () => this.selectDesign(design.file)
                }, app.translator.trans(design.title).join('') + (changed ? ' *' : ''));
            })),

            m('.DecoBoxToolbar', [
                m('code', 'storage/decobox/' + file),
                m('.DecoBoxSave', [
                Button.component({
                    className: 'Button Button--primary',
                    icon: 'fas fa-save',
                    loading: this.saving,
                    disabled: this.loading ||
                              this.saving ||
                              !data ||
                              data.code === data.original,
                    onclick: () => this.saveCss()
                }, app.translator.trans('decobox.admin.save'))
            ])
            ]),

            m('.DecoBoxEditorContainer', {
                oncreate: vnode => {
                    this.editorContainer = vnode.dom;
                    this.resizeHandler = () => this.resizeEditor();
                    window.addEventListener('resize', this.resizeHandler);
                    this.resizeEditor();
                },
                onupdate: () => this.resizeEditor(),
                onremove: () => {
                    window.removeEventListener('resize', this.resizeHandler);
                    this.editorContainer = null;
                }
            }, [
                this.loading
                    ? m('p', { key: 'loading' }, app.translator.trans('decobox.admin.loading'))
                    : data
                        ? m('.DecoBoxEditor', {
                            key: file,

                            oncreate: vnode => {
                                vnode.state.editor = new EditorView({
                                    doc: data.code,
                                    parent: vnode.dom,
                                    extensions: [
                                        basicSetup,
                                        css(),
                                        oneDark,
                                        EditorView.lineWrapping,
                                        EditorView.theme({
                                            '&': {
                                                height: '100%',
                                                fontSize: '14px'
                                            },
                                            '.cm-scroller': {
                                                overflow: 'auto'
                                            }
                                        }),
                                        EditorView.updateListener.of(update => {
                                            if (update.docChanged) {
                                                data.code = update.state.doc.toString();
                                                this.message = '';
                                                m.redraw();
                                            }
                                        })
                                    ]
                                });
                            },

                            onremove: vnode => {
                                vnode.state.editor?.destroy();
                            }
                        })
                        : m('p', { key: 'error' }, app.translator.trans('decobox.admin.no_file')),
            ]),


            m('.DecoBoxMessages', [
                this.error
                ? m('.Alert.Alert--error', this.error)
                : null,

            this.message
                ? m('.Alert.Alert--success', this.message)
                : null
            ]),

        ]);
    }
}

export const extend = [
    new Extend.Admin().page(DecoBoxPage),
];
