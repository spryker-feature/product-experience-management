const FORM_SELECTOR = '#customer-item-number-form';
const HINT_SELECTOR = '[data-qa="customer-item-number-replacement-hint"]';
const HINT_TEXT_SELECTOR = '[data-qa="customer-item-number-replacement-hint-text"]';
const REQUEST_DELAY_IN_MILLISECONDS = 300;

interface ReplacementHintSegment {
    text: string;
    isEmphasised: boolean;
}

function isSegment(value: unknown): value is ReplacementHintSegment {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const candidate = value as Record<string, unknown>;

    return typeof candidate.text === 'string' && typeof candidate.isEmphasised === 'boolean';
}

function readSegments(data: unknown): ReplacementHintSegment[] {
    if (typeof data !== 'object' || data === null) {
        return [];
    }

    const segments = (data as Record<string, unknown>).replacementHintSegments;

    // All or nothing: dropping single segments would render half a sentence.
    return Array.isArray(segments) && segments.every(isSegment) ? segments : [];
}

class CustomerItemNumberReplacementHint {
    readonly #form: HTMLFormElement;
    readonly #hint: HTMLElement;
    readonly #hintText: HTMLElement;
    readonly #url: string;
    #delayTimeoutId: number | undefined = undefined;
    #abortController: AbortController | null = null;
    #lastQuery: string | null = null;

    constructor(form: HTMLFormElement, hint: HTMLElement, hintText: HTMLElement, url: string) {
        this.#form = form;
        this.#hint = hint;
        this.#hintText = hintText;
        this.#url = url;
    }

    static fromDocument(): CustomerItemNumberReplacementHint | null {
        const form = document.querySelector<HTMLFormElement>(FORM_SELECTOR);
        const hint = document.querySelector<HTMLElement>(HINT_SELECTOR);
        const hintText = document.querySelector<HTMLElement>(HINT_TEXT_SELECTOR);

        if (form === null || hint === null || hintText === null) {
            return null;
        }

        const url = hint.dataset.url;

        if (!url) {
            console.error('The customer item number replacement hint carries no endpoint, so it stays empty.');

            return null;
        }

        return new CustomerItemNumberReplacementHint(form, hint, hintText, url);
    }

    listen(): void {
        // select2 reports a pick with `$.trigger('change')`, which no native listener receives.
        jQuery(this.#form).on('change input', () => this.#requestWithDelay());
    }

    #requestWithDelay(): void {
        window.clearTimeout(this.#delayTimeoutId);
        this.#delayTimeoutId = window.setTimeout(() => void this.#request(), REQUEST_DELAY_IN_MILLISECONDS);
    }

    async #request(): Promise<void> {
        const query = this.#buildParameters().toString();

        // The `change` that follows `input` on blur describes the same state of the form.
        if (query === this.#lastQuery) {
            return;
        }

        this.#lastQuery = query;

        // An answer to an earlier state of the form is no longer needed, so stop the server and network work.
        this.#abortController?.abort();
        const controller = new AbortController();
        this.#abortController = controller;

        try {
            const response = await fetch(`${this.#url}?${query}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`The replacement hint request answered ${response.status}.`);
            }

            const data: unknown = await response.json();

            if (!controller.signal.aborted) {
                this.#show(readSegments(data));
            }
        } catch (error: unknown) {
            if (controller.signal.aborted) {
                return;
            }

            // Let the same state of the form try again, and do not leave a hint that describes an earlier state.
            this.#lastQuery = null;
            this.#show([]);
            console.error('Could not read the customer item number replacement hint.', error);
        }
    }

    #buildParameters(): URLSearchParams {
        // `new URLSearchParams(formData)` does not type-check, because FormData may contain files.
        const parameters = new URLSearchParams();

        new FormData(this.#form).forEach((value, key) => {
            if (typeof value === 'string') {
                parameters.append(key, value);
            }
        });

        return parameters;
    }

    #show(segments: ReplacementHintSegment[]): void {
        const sentence = segments.map((segment) => segment.text).join('');

        // Rewriting the status region with the sentence it already shows announces it again.
        if (sentence === this.#hintText.textContent) {
            return;
        }

        this.#hintText.replaceChildren(...segments.map((segment) => this.#createSegmentNode(segment)));
        this.#hint.hidden = sentence === '';
    }

    #createSegmentNode(segment: ReplacementHintSegment): HTMLElement | Text {
        // `textContent` and never `innerHTML`: the sentence carries an owner name and two item numbers.
        const node = segment.isEmphasised ? document.createElement('strong') : document.createTextNode('');
        node.textContent = segment.text;

        return node;
    }
}

document.addEventListener('DOMContentLoaded', () => CustomerItemNumberReplacementHint.fromDocument()?.listen());
