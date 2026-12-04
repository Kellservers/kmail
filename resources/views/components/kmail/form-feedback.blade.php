<div x-cloak x-show="formErrors.length" role="alert" tabindex="-1" data-form-errors class="text-sm text-red-700 dark:text-red-300">
    <template x-for="(message, index) in formErrors" :key="index"><p x-text="message"></p></template>
</div>
