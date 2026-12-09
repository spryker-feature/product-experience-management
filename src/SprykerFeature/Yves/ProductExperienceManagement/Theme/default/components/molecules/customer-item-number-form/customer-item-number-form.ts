import Component from 'ShopUi/models/component';
import { error } from 'ShopUi/app/logger';
import AjaxProvider, { EVENT_FETCHED, EVENT_FETCHING } from 'ShopUi/components/molecules/ajax-provider/ajax-provider';
import MainPopup, {
    EVENT_CLOSE_POPUP,
    EVENT_OPEN_POPUP,
    EVENT_POPUP_OPENED,
} from 'ShopUi/components/molecules/main-popup/main-popup';

interface CustomerItemNumberSaveResponse {
    isSuccessful: boolean;
    itemNumber: string;
    errors: string[];
}

interface CustomerItemNumberDeleteResponse {
    isSuccessful: boolean;
    errors: string[];
}

export default class CustomerItemNumberForm extends Component {
    protected provider: AjaxProvider;
    protected deleteProvider: AjaxProvider;
    protected deletePopup: MainPopup;
    protected form: HTMLFormElement;
    protected input: HTMLInputElement;
    protected saveButton: HTMLButtonElement;
    protected cancelButton: HTMLButtonElement;
    protected display: HTMLElement;
    protected badge: HTMLElement;
    protected value: HTMLElement;
    protected editLink: HTMLButtonElement;
    protected deleteButton: HTMLButtonElement;
    protected suggestLink: HTMLButtonElement;
    protected suggestContainer: HTMLElement;
    protected errorMessage: HTMLElement;
    protected successMessage: HTMLElement;
    protected deleteErrorMessage: HTMLElement;

    protected readonly hiddenClassName = 'is-hidden';

    protected readyCallback(): void {}

    protected init(): void {
        this.provider = this.querySelector<AjaxProvider>(`.${this.jsName}__provider`);
        this.deleteProvider = this.querySelector<AjaxProvider>(`.${this.jsName}__delete-provider`);
        this.deletePopup = this.querySelector<MainPopup>(`.${this.jsName}__delete-popup`);
        this.form = this.querySelector<HTMLFormElement>(`.${this.jsName}__form`);
        this.input = this.querySelector<HTMLInputElement>(`.${this.jsName}__input`);
        this.saveButton = this.querySelector<HTMLButtonElement>(`.${this.jsName}__save-button`);
        this.cancelButton = this.querySelector<HTMLButtonElement>(`.${this.jsName}__cancel-button`);
        this.display = this.querySelector<HTMLElement>(`.${this.jsName}__display`);
        this.badge = this.querySelector<HTMLElement>(`.${this.jsName}__badge`);
        this.value = this.querySelector<HTMLElement>(`.${this.jsName}__value`);
        this.editLink = this.querySelector<HTMLButtonElement>(`.${this.jsName}__edit-link`);
        this.deleteButton = this.querySelector<HTMLButtonElement>(`.${this.jsName}__delete-button`);
        this.suggestLink = this.querySelector<HTMLButtonElement>(`.${this.jsName}__suggest-link`);
        this.suggestContainer = this.querySelector<HTMLElement>(`.${this.jsName}__suggest`);
        this.errorMessage = this.querySelector<HTMLElement>(`.${this.jsName}__error`);
        this.successMessage = this.querySelector<HTMLElement>(`.${this.jsName}__success`);
        this.deleteErrorMessage = this.querySelector<HTMLElement>(`.${this.jsName}__delete-error`);

        this.mapEvents();
    }

    protected mapEvents(): void {
        this.editLink.addEventListener('click', () => this.openForm());
        this.deleteButton.addEventListener('click', () =>
            this.deletePopup.dispatchEvent(new CustomEvent(EVENT_OPEN_POPUP)),
        );
        this.deletePopup.addEventListener(EVENT_POPUP_OPENED, () => this.mapConfirmDeleteEvent(), { once: true });
        this.suggestLink.addEventListener('click', () => this.openForm());
        this.cancelButton.addEventListener('click', () => this.closeForm());
        this.form.addEventListener('submit', (event: Event) => this.onSubmit(event));
        this.provider.addEventListener(EVENT_FETCHING, () => (this.saveButton.disabled = true));
        this.provider.addEventListener(EVENT_FETCHED, () => (this.saveButton.disabled = false));
    }

    protected openForm(): void {
        this.hideMessages();
        this.input.value = this.value.textContent.trim();
        this.toggleForm(true);
        this.input.focus();
    }

    protected closeForm(): void {
        this.hideMessages();
        this.toggleForm(false);
    }

    protected toggleForm(isOpen: boolean): void {
        this.form.classList.toggle(this.hiddenClassName, !isOpen);
        this.display.classList.toggle(this.hiddenClassName, isOpen);
        this.editLink.setAttribute('aria-expanded', String(isOpen));
        this.suggestLink.setAttribute('aria-expanded', String(isOpen));
    }

    protected async onSubmit(event: Event): Promise<void> {
        event.preventDefault();
        this.hideMessages();

        try {
            await this.save();
        } catch (requestError) {
            error('The customer item number request failed.', requestError);
            this.showErrors([this.getAttribute('request-error-message')]);
        }
    }

    protected async save(): Promise<void> {
        const responseData = await this.provider.fetch<CustomerItemNumberSaveResponse>(new FormData(this.form));

        if (!responseData) {
            throw new Error('The response is not valid JSON.');
        }

        if (!responseData.isSuccessful) {
            this.showErrors(responseData.errors);

            return;
        }

        this.showSavedItemNumber(responseData.itemNumber);
    }

    protected mapConfirmDeleteEvent(): void {
        // The popup moves its content to a clone in the body when it opens, so the button is read from the clone.
        const confirmButton = this.deletePopup.clone.querySelector<HTMLButtonElement>(
            `.${this.jsName}__confirm-delete`,
        );

        confirmButton.addEventListener('click', () => this.onDelete(confirmButton));
    }

    protected async onDelete(confirmButton: HTMLButtonElement): Promise<void> {
        this.hideMessages();
        confirmButton.disabled = true;

        try {
            await this.delete();
        } catch (requestError) {
            error('The customer item number request failed.', requestError);
            this.showMessage(this.deleteErrorMessage, this.getAttribute('request-error-message'));
        } finally {
            confirmButton.disabled = false;
            this.deletePopup.dispatchEvent(new CustomEvent(EVENT_CLOSE_POPUP));
        }
    }

    protected async delete(): Promise<void> {
        const responseData = await this.deleteProvider.fetch<CustomerItemNumberDeleteResponse>(new FormData(this.form));

        if (!responseData) {
            throw new Error('The response is not valid JSON.');
        }

        if (!responseData.isSuccessful) {
            this.showMessage(this.deleteErrorMessage, responseData.errors.join(' '));

            return;
        }

        this.showDeletedItemNumber();
    }

    protected showDeletedItemNumber(): void {
        this.value.textContent = '';
        this.input.value = '';
        this.badge.classList.add(this.hiddenClassName);
        this.editLink.classList.add(this.hiddenClassName);
        this.deleteButton.classList.add(this.hiddenClassName);
        this.suggestContainer.classList.remove(this.hiddenClassName);
        this.toggleForm(false);
        this.showMessage(this.successMessage, this.getAttribute('deleted-message'));
        this.suggestLink.focus();
    }

    protected showMessage(messageElement: HTMLElement, message: string): void {
        messageElement.textContent = message;
        messageElement.classList.remove(this.hiddenClassName);
    }

    protected showSavedItemNumber(itemNumber: string): void {
        this.value.textContent = itemNumber;
        this.badge.classList.remove(this.hiddenClassName);
        this.editLink.classList.remove(this.hiddenClassName);
        this.deleteButton.classList.remove(this.hiddenClassName);
        this.suggestContainer.classList.add(this.hiddenClassName);
        this.toggleForm(false);
        this.successMessage.textContent = this.getAttribute('saved-message');
        this.successMessage.classList.remove(this.hiddenClassName);
        this.editLink.focus();
    }

    protected showErrors(messages: string[]): void {
        this.errorMessage.textContent = messages.join(' ');
        this.errorMessage.classList.remove(this.hiddenClassName);
        this.input.setAttribute('aria-invalid', 'true');
    }

    protected hideMessages(): void {
        this.errorMessage.classList.add(this.hiddenClassName);
        this.successMessage.classList.add(this.hiddenClassName);
        this.deleteErrorMessage.classList.add(this.hiddenClassName);
        this.input.removeAttribute('aria-invalid');
    }
}
