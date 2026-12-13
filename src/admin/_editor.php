<?php
/**
 * Renders a Lexical rich-text editor.
 *
 * @param string $fieldName   Name of the hidden textarea (submitted in form)
 * @param string $initialHtml Initial HTML content
 * @param string $editorId    Unique ID suffix (default: "main")
 */
function renderEditor(string $fieldName, string $initialHtml = '', string $editorId = 'main'): void {
    $containerId   = 'lexical-' . $editorId;
    $hiddenInputId = 'lexical-html-' . $editorId;
    $safeHtml      = htmlspecialchars($initialHtml, ENT_QUOTES);
    ?>
<div class="lexical-toolbar">
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.undo('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_UNDO')) ?>"><i class="fas fa-undo"></i></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.redo('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_REDO')) ?>"><i class="fas fa-redo"></i></button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.bold('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_BOLD')) ?>"><b>B</b></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.italic('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_ITALIC')) ?>"><i>I</i></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.underline('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_UNDERLINE')) ?>"><u>U</u></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.strikethrough('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_STRIKE')) ?>"><s>S</s></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.code('<?= $containerId ?>')" title="Code"><i class="fas fa-code"></i></button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.h1('<?= $containerId ?>')">H1</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.h2('<?= $containerId ?>')">H2</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.h3('<?= $containerId ?>')">H3</button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.ul('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_UL')) ?>"><i class="fas fa-list-ul"></i></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.ol('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_OL')) ?>"><i class="fas fa-list-ol"></i></button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.link('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_LINK')) ?>"><i class="fas fa-link"></i></button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.image('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_IMAGE')) ?>"><i class="fas fa-image"></i></button>
    <button type="button" class="btn btn-sm btn-outline-danger" onclick="LexicalAdmin.clearUploads()" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_CLEAR')) ?>"><i class="fas fa-trash-alt"></i></button>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.video('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_VIDEO')) ?>"><i class="fab fa-youtube"></i></button>
    <span class="toolbar-sep"></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="LexicalAdmin.toggleSource('<?= $containerId ?>')" title="<?= htmlspecialchars(__a('ADMIN_EDITOR_SOURCE')) ?>"><i class="fas fa-code"></i></button>
</div>
<div class="lexical-editor-wrap" style="position: relative;">
    <div id="<?= $containerId ?>"></div>
    <div id="codemirror-container-<?= $containerId ?>" style="display: none; position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 10;"></div>
</div>
<input type="hidden" name="<?= htmlspecialchars($fieldName) ?>" id="<?= $hiddenInputId ?>" value="<?= $safeHtml ?>">

<?php if (!defined('LEXICAL_BUNDLE_LOADED')): define('LEXICAL_BUNDLE_LOADED', true); ?>
<!-- CodeMirror CSS -->
<link rel="stylesheet" href="../lib/codemirror/5.65.13/codemirror.min.css">
<!-- CodeMirror JS -->
<script src="../lib/codemirror/5.65.13/codemirror.min.js"></script>
<script src="../lib/codemirror/5.65.13/mode/xml/xml.min.js"></script>
<script src="../lib/codemirror/5.65.13/mode/javascript/javascript.min.js"></script>
<script src="../lib/codemirror/5.65.13/mode/css/css.min.js"></script>
<script src="../lib/codemirror/5.65.13/mode/htmlmixed/htmlmixed.min.js"></script>
<script>window.tswEditorTexts = <?= json_encode(['linkPrompt' => __a('ADMIN_EDITOR_LINK_PROMPT'), 'uploadFailed' => __a('ADMIN_EDITOR_UPLOAD_FAILED'), 'videoPrompt' => __a('ADMIN_EDITOR_VIDEO_PROMPT'), 'videoInvalid' => __a('ADMIN_EDITOR_VIDEO_INVALID'), 'requestFailed' => __a('ADMIN_EDITOR_REQUEST_FAILED'), 'clearConfirm' => __a('ADMIN_EDITOR_CLEAR_CONFIRM'), 'clearDone' => __a('ADMIN_EDITOR_CLEAR_DONE'), 'clearFailed' => __a('ADMIN_EDITOR_CLEAR_FAILED')]) ?>;</script>
<script>window.ADMIN_CSRF_TOKEN = <?= json_encode(\Wruczek\TSWebsite\Utils\CsrfUtils::getToken()) ?>;</script>
<script src="js/editor.bundle.js?v=<?= filemtime(__DIR__ . '/js/editor.bundle.js') ?>"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    LexicalAdmin.init(
        '<?= $containerId ?>',
        '<?= $hiddenInputId ?>',
        <?= json_encode($initialHtml) ?>
    );
});
</script>
<?php
}
