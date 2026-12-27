<?php
/**
 * Hộp hỏi đáp tự động.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
?>
<div style="position: fixed; right: 20px; bottom: 20px; z-index: 50; display: flex; flex-direction: column; align-items: flex-end; gap: 12px">
<vb-if data-if="chat" hidden>
<div role="dialog" aria-label="Chat" style="width: min(380px, calc(100vw - 40px)); background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 20px 50px -12px rgba(6,40,48,.5)">
<div style="background: #14525C; color: #fff; padding: 14px 20px; line-height: 1.4"><strong><span lang="vi">Trợ lý Vịnh Bình Yên</span><span lang="en">Vinh Binh Yen Assistant</span></strong><div style="font-size: 14px; color: #CFE3E1"><span lang="vi">Hỗ trợ tự động 24/7</span><span lang="en">Automated 24/7 support</span></div></div>
<div aria-live="polite" style="height: 280px; overflow-y: auto; padding: 16px; display: flex; flex-direction: column; gap: 10px; background: #F3F8F6; font-size: 15px; line-height: 1.55" data-ref="logRef">
<vb-for data-for="msgs" data-as="m"><template><div data-b='{"style":"align-self: {{m.side}}; max-width: 86%; padding: 10px 14px; border-radius: 8px; background: {{m.bg}}; color: {{m.fg}}; white-space: pre-line"}'><span data-t="{{ m.text }}"></span></div></template></vb-for>
</div>
<div style="display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 14px 0"><vb-for data-for="sugg" data-as="s"><template><button style="min-height: 44px; padding: 0 12px; border: 1px solid #A9C9C5; border-radius: 4px; background: #fff; color: #17616A; font-size: 14px; cursor: pointer" data-on='{"click":"s.send"}'><span data-t="{{ s.t }}"></span></button></template></vb-for></div>
<form style="display: flex; gap: 8px; padding: 12px 14px 14px" data-on='{"submit":"sendChat"}'><input value="" aria-label="Hỏi về giá phòng, thuê xe..." placeholder="Hỏi về giá phòng, thuê xe..." style="flex: 1; min-width: 0; height: 46px; box-sizing: border-box; padding: 0 14px; border: 1px solid #A9C9C5; border-radius: 4px; color: #17353A" data-b='{"value":"{{draft}}","aria-label":"{{chatPh}}","placeholder":"{{chatPh}}"}' data-on='{"input":"onDraft"}'><button class="btn sea" type="submit" style="height: 46px; padding: 0 18px; border: 0; border-radius: 4px; background: #17616A; color: #fff; font-weight: 500; cursor: pointer"><span lang="vi">Gửi</span><span lang="en">Send</span></button></form>
</div>
</vb-if>
<button class="btn sun" aria-expanded="false" style="height: 54px; padding: 0 24px; border: 0; border-radius: 27px; background: #E9B65A; color: #0C3B44; font-weight: 600; display: flex; align-items: center; gap: 10px; cursor: pointer; box-shadow: 0 10px 26px -6px rgba(6,40,48,.5)" data-b='{"aria-expanded":"{{chat}}"}' data-on='{"click":"toggleChat"}'><svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h16v11H10l-4 4v-4H3z"></path></svg><span lang="vi">Hỏi AI</span><span lang="en">Ask AI</span></button>
</div>
