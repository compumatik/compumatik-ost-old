<?php
/*********************************************************************
    todo.php  —  To Do (Modern look), tab next to Directory/Reply

    Top (about 3/4): MY to-do list, private, only this technician sees it.
    Bottom (about 1/4): the SHARED team box, every technician can add,
    change and delete in it.
    Both are rich-text (Jodit) and save automatically. Stored in
    ost_cm_todo (staff_id = tech, 0 = shared); saves go through
    modern.ajax.php (todo_get / todo_save) with a version check, so two
    techs can't silently overwrite each other's changes in the shared box.
**********************************************************************/
require('staff.inc.php');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

if (!UI_MODERN) { header('Location: directory.php'); exit; }   // Modern look only

$mine   = CM::todoGet($thisuser->getId());
$shared = CM::todoGet(0);

$nav->setTabActive('todo');
$nav->addSubMenu(array('desc'=>'To Do','title'=>'My private list + the shared team box','href'=>'todo.php','iconclass'=>'Ticket'));
require_once(STAFFINC_DIR.'header.inc.php');
?>
<div class="cm-todo">
    <section class="cm-todo-box cm-todo-mine" aria-labelledby="cm-todo-mine-h">
        <div class="cm-todo-head">
            <h2 id="cm-todo-mine-h">&#128221; My To Do <span class="cm-todo-tag">Private &mdash; only you see this</span></h2>
            <span class="cm-todo-status" id="cm-todo-mine-st" aria-live="polite"><?=$mine['updated'] ? 'Saved '.CM::h($mine['updated']) : ''?></span>
        </div>
        <textarea id="cm-todo-mine-ed"><?=CM::h($mine['body'])?></textarea>
    </section>

    <section class="cm-todo-box cm-todo-shared" aria-labelledby="cm-todo-shared-h">
        <div class="cm-todo-head">
            <h2 id="cm-todo-shared-h">&#128101; Shared with all techs <span class="cm-todo-tag cm-todo-tag-team">Everyone can add and delete</span></h2>
            <span class="cm-todo-status" id="cm-todo-shared-st" aria-live="polite"><?=$shared['updated'] ? 'Last change by '.CM::h($shared['by']).', '.CM::h($shared['updated']) : ''?></span>
        </div>
        <div class="cm-todo-conflict" id="cm-todo-shared-conflict" hidden>
            <b>Someone else changed the shared box while you were typing</b> &mdash; your change is not saved yet.
            <span class="cm-todo-conflict-who"></span>
            <button type="button" class="cm-btn" data-act="theirs">Show their version (drop mine)</button>
            <button type="button" class="cm-btn cm-btn-primary" data-act="mine">Save mine over it</button>
        </div>
        <textarea id="cm-todo-shared-ed"><?=CM::h($shared['body'])?></textarea>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    if (!window.Jodit) return;
    function post(data, ok, fail){
        var x = new XMLHttpRequest();
        x.open('POST', 'modern.ajax.php', true);
        x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        x.onload = function(){
            var r = null; try { r = JSON.parse(x.responseText); } catch(e) {}
            if (x.status === 200 && r && !r.error) ok(r); else (fail || function(){})((r && r.error) || 'Save failed');
        };
        x.onerror = function(){ (fail || function(){})('No connection'); };
        x.send(Object.keys(data).map(function(k){ return encodeURIComponent(k)+'='+encodeURIComponent(data[k]); }).join('&'));
    }

    function box(scope, version, heightVh){
        var st = document.getElementById('cm-todo-'+scope+'-st');
        var ed = Jodit.make('#cm-todo-'+scope+'-ed', {
            language: 'en', height: Math.max(scope === 'mine' ? 260 : 150, Math.round(window.innerHeight * heightVh / 100)),
            toolbarAdaptive: false, toolbarSticky: false,
            buttons: 'undo,redo,|,bold,italic,underline,strikethrough,|,brush,|,ul,ol,outdent,indent,|,link,table,hr,|,eraser,fullsize',
            showCharsCounter: false, showWordsCounter: false, showXPathInStatusbar: false,
            spellcheck: true, askBeforePasteHTML: false, askBeforePasteFromWord: false, defaultActionOnPaste: 'insert_clear_html',
            uploader: { insertImageAsBase64URI: false },
            disablePlugins: 'speech-recognize,ai-assistant,powered-by-jodit,about,source'
        });
        var me = { ed: ed, version: version, dirty: false, saving: false, timer: null, silent: false, conflict: null };
        function setVal(html){ me.silent = true; ed.value = html; me.silent = false; }
        function label(t){ return t.updated ? (scope === 'shared' ? 'Last change by '+t.by+', '+t.updated : 'Saved '+t.updated) : ''; }
        me.save = function(force){
            if (me.saving) { clearTimeout(me.timer); me.timer = setTimeout(me.save, 800); return; }
            me.saving = true; st.textContent = 'Saving…';
            var html = ed.value;
            post({a:'todo_save', scope:scope, html:html, version: force ? me.conflict.version : me.version}, function(r){
                me.saving = false;
                if (r.conflict) {   // someone saved in between: keep my text, ask what to do
                    me.conflict = r.todo;
                    var c = document.getElementById('cm-todo-'+scope+'-conflict');
                    if (c) { c.querySelector('.cm-todo-conflict-who').textContent = r.todo.by ? '(' + r.todo.by + ', ' + r.todo.updated + ')' : ''; c.hidden = false; }
                    st.textContent = 'Not saved — see above';
                    return;
                }
                me.version = r.todo.version; me.conflict = null;
                if (ed.value === html) me.dirty = false; else me.timer = setTimeout(me.save, 800);   // typed while saving
                st.textContent = label(r.todo);
                var c2 = document.getElementById('cm-todo-'+scope+'-conflict'); if (c2) c2.hidden = true;
            }, function(err){ me.saving = false; st.textContent = '⚠ ' + err + ' — retrying'; me.timer = setTimeout(me.save, 5000); });
        };
        ed.events.on('change', function(){
            if (me.silent) return;
            me.dirty = true; st.textContent = 'Typing…';
            clearTimeout(me.timer);
            if (!me.conflict) me.timer = setTimeout(me.save, 1200);
        });
        ed.events.on('blur', function(){ if (me.dirty && !me.conflict) { clearTimeout(me.timer); me.save(); } });
        // pick up other people's changes (shared box) when I'm not in the middle of my own
        me.refresh = function(){
            if (me.dirty || me.saving || me.conflict || document.hidden) return;
            post({a:'todo_get', scope:scope}, function(r){
                if (me.dirty || me.saving || r.todo.version === me.version) return;
                me.version = r.todo.version; setVal(r.todo.body); st.textContent = label(r.todo);
            });
        };
        me.useTheirs = function(){ me.version = me.conflict.version; setVal(me.conflict.body); me.dirty = false; me.conflict = null; st.textContent = ''; };
        return me;
    }

    var mine   = box('mine',   <?=(int)$mine['version']?>,   52);
    var shared = box('shared', <?=(int)$shared['version']?>, 18);

    document.getElementById('cm-todo-shared-conflict').addEventListener('click', function(e){
        var a = e.target.getAttribute('data-act'); if (!a) return;
        this.hidden = true;
        if (a === 'theirs') shared.useTheirs(); else shared.save(true);
    });
    setInterval(shared.refresh, 20000);
    setInterval(mine.refresh, 60000);   // same tech in two tabs/PCs
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) { shared.refresh(); mine.refresh(); } });
    window.addEventListener('beforeunload', function(e){
        if (mine.dirty || shared.dirty) { e.preventDefault(); e.returnValue = ''; }
    });
});
</script>
<?php require_once(STAFFINC_DIR.'footer.inc.php'); ?>
