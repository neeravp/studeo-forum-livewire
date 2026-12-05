// resources/js/forum-livewire.ts
function fallbackCopyText(text, source) {
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
		source.focus();
		source.select();
		try {
			if (document.execCommand("copy")) return true;
		} catch {}
	}
	const textarea = document.createElement("textarea");
	textarea.value = text;
	textarea.setAttribute("readonly", "");
	textarea.style.position = "fixed";
	textarea.style.top = "-9999px";
	textarea.style.opacity = "0";
	document.body.appendChild(textarea);
	textarea.select();
	let copied = false;
	try {
		copied = document.execCommand("copy");
	} catch {
		copied = false;
	} finally {
		document.body.removeChild(textarea);
	}
	if (!copied && (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement)) {
		source.focus();
		source.select();
	}
	return copied;
}
var copyTimers = /* @__PURE__ */ new WeakMap();
function markCopied(trigger) {
	const existingTimer = copyTimers.get(trigger);
	if (existingTimer !== void 0) window.clearTimeout(existingTimer);
	const copiedLabel = trigger.dataset.forumCopiedLabel;
	if (copiedLabel !== void 0 && copiedLabel !== "") {
		if (trigger.dataset.forumOriginalAriaLabel === void 0) trigger.dataset.forumOriginalAriaLabel = trigger.getAttribute("aria-label") ?? "";
		if (trigger.dataset.forumOriginalTitle === void 0) trigger.dataset.forumOriginalTitle = trigger.getAttribute("title") ?? "";
		trigger.setAttribute("aria-label", copiedLabel);
		trigger.setAttribute("title", copiedLabel);
	}
	trigger.setAttribute("data-forum-copied", "true");
	trigger.setAttribute("data-forum-copy-state", "copied");
	const timer = window.setTimeout(() => {
		trigger.removeAttribute("data-forum-copied");
		trigger.removeAttribute("data-forum-copy-state");
		if (trigger.dataset.forumOriginalAriaLabel !== void 0) trigger.setAttribute("aria-label", trigger.dataset.forumOriginalAriaLabel);
		if (trigger.dataset.forumOriginalTitle !== void 0) trigger.setAttribute("title", trigger.dataset.forumOriginalTitle);
		copyTimers.delete(trigger);
	}, 2e3);
	copyTimers.set(trigger, timer);
}
function markFallbackSelected(trigger) {
	trigger.setAttribute("data-forum-copy-state", "selected");
	window.setTimeout(() => {
		trigger.removeAttribute("data-forum-copy-state");
	}, 2e3);
}
function resolveCopySource(trigger) {
	const selector = trigger.dataset.forumCopy ?? "";
	return selector !== "" ? document.querySelector(selector) : null;
}
function resolveCopyText(trigger, source) {
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) return source.value.trim();
	return source?.textContent?.trim() ?? trigger.dataset.forumCopyValue ?? "";
}
function onCopyClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const trigger = target.closest("[data-forum-copy]");
	if (trigger === null) return;
	const source = resolveCopySource(trigger);
	const text = resolveCopyText(trigger, source);
	if (text === "") return;
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
		source.focus();
		source.select();
	}
	if (navigator.clipboard !== void 0 && typeof navigator.clipboard.writeText === "function") {
		navigator.clipboard.writeText(text).then(() => {
			markCopied(trigger);
		}, () => {
			if (fallbackCopyText(text, source)) markCopied(trigger);
			else markFallbackSelected(trigger);
		});
		return;
	}
	if (fallbackCopyText(text, source)) markCopied(trigger);
	else markFallbackSelected(trigger);
}
var TOOLBAR_SNIPPETS = {
	heading: {
		prefix: "## ",
		suffix: "",
		placeholder: "Heading",
		block: true
	},
	bold: {
		prefix: "**",
		suffix: "**",
		placeholder: "bold text"
	},
	italic: {
		prefix: "*",
		suffix: "*",
		placeholder: "italic text"
	},
	underline: {
		prefix: "++",
		suffix: "++",
		placeholder: "underlined text"
	},
	strike: {
		prefix: "~~",
		suffix: "~~",
		placeholder: "strikethrough"
	},
	code: {
		prefix: "`",
		suffix: "`",
		placeholder: "code"
	},
	"code-block": {
		prefix: "```\n",
		suffix: "\n```",
		placeholder: "// code here",
		block: true
	},
	quote: {
		prefix: "> ",
		suffix: "",
		placeholder: "Quoted text",
		block: true
	},
	ul: {
		prefix: "- ",
		suffix: "",
		placeholder: "List item",
		block: true
	},
	ol: {
		prefix: "1. ",
		suffix: "",
		placeholder: "List item",
		block: true
	},
	table: {
		prefix: "| Column 1 | Column 2 |\n| --- | --- |\n| Value 1 | Value 2 |",
		suffix: "",
		placeholder: "",
		block: true
	},
	link: {
		prefix: "[",
		suffix: "](https://example.com)",
		placeholder: "link text"
	}
};
function applySnippetToTextarea(textarea, snippet) {
	const rawStart = textarea.selectionStart ?? textarea.value.length;
	const rawEnd = textarea.selectionEnd ?? textarea.value.length;
	const insertOnly = snippet.suffix === "" && snippet.placeholder === "";
	const lineEnd = textarea.value.indexOf("\n", rawEnd);
	const start = insertOnly ? lineEnd === -1 ? textarea.value.length : lineEnd : rawStart;
	const end = insertOnly ? start : rawEnd;
	const selected = textarea.value.slice(start, end);
	const content = selected !== "" ? selected : snippet.placeholder;
	const leading = insertOnly ? start > 0 ? "\n\n" : "" : snippet.block && start > 0 && textarea.value[start - 1] !== "\n" ? "\n" : "";
	const replacement = `${leading}${snippet.prefix}${content}${snippet.suffix}`;
	textarea.value = textarea.value.slice(0, start) + replacement + textarea.value.slice(end);
	const cursorStart = insertOnly ? start + replacement.length : start + leading.length + snippet.prefix.length;
	const cursorEnd = insertOnly ? cursorStart : cursorStart + content.length;
	textarea.focus();
	textarea.setSelectionRange(cursorStart, cursorEnd);
	textarea.dispatchEvent(new Event("input", { bubbles: true }));
}
function onComposerActionClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const uploadTrigger = target.closest("[data-composer-upload-trigger]");
	if (uploadTrigger !== null) {
		(uploadTrigger.closest("[data-forum-composer]")?.querySelector("[data-composer-file-input]"))?.click();
		return;
	}
	const button = target.closest("[data-composer-action]");
	if (button === null) return;
	const snippet = TOOLBAR_SNIPPETS[button.dataset.composerAction ?? ""];
	if (snippet === void 0) return;
	const textarea = button.closest("[data-forum-composer]")?.querySelector("[data-composer-textarea]");
	if (textarea !== void 0 && textarea !== null) applySnippetToTextarea(textarea, snippet);
}
function onConfirmToggleClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const arm = target.closest("[data-forum-confirm-arm]");
	if (arm !== null) {
		const panel = arm.closest("[data-forum-confirm-group]")?.querySelector("[data-forum-confirm-panel]");
		arm.classList.add("hidden");
		panel?.classList.remove("hidden");
		return;
	}
	const cancel = target.closest("[data-forum-confirm-cancel]");
	if (cancel !== null) {
		const group = cancel.closest("[data-forum-confirm-group]");
		const armBtn = group?.querySelector("[data-forum-confirm-arm]");
		(group?.querySelector("[data-forum-confirm-panel]"))?.classList.add("hidden");
		armBtn?.classList.remove("hidden");
	}
}
function onComposerDragOver(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const zone = target.closest("[data-composer-dropzone]");
	if (zone === null) return;
	event.preventDefault();
	zone.setAttribute("data-composer-dragging", "true");
}
function onComposerDragLeave(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	target.closest("[data-composer-dropzone]")?.removeAttribute("data-composer-dragging");
}
function onComposerDrop(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const zone = target.closest("[data-composer-dropzone]");
	if (zone === null) return;
	event.preventDefault();
	zone.removeAttribute("data-composer-dragging");
	const files = event.dataTransfer?.files;
	const input = zone.closest("[data-forum-composer]")?.querySelector("[data-composer-file-input]");
	if (files === void 0 || files.length === 0 || input === null || input === void 0) return;
	const transfer = new DataTransfer();
	transfer.items.add(files[0]);
	input.files = transfer.files;
	input.dispatchEvent(new Event("change", { bubbles: true }));
}
if (document.documentElement.dataset.forumLivewireScript === void 0) {
	document.documentElement.dataset.forumLivewireScript = "ready";
	document.addEventListener("click", onCopyClick, true);
	document.addEventListener("click", onComposerActionClick, true);
	document.addEventListener("click", onConfirmToggleClick, true);
	document.addEventListener("dragover", onComposerDragOver, true);
	document.addEventListener("dragleave", onComposerDragLeave, true);
	document.addEventListener("drop", onComposerDrop, true);
}
