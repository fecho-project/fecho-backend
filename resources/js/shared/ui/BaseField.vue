<script setup>
    defineProps({
        modelValue: { type: String, default: '' },
        label: { type: String, default: '' },
        type: { type: String, default: 'text' },
        placeholder: { type: String, default: '' },
        error: { type: String, default: '' },
        autocomplete: { type: String, default: null },
    })

    const emit = defineEmits(['update:modelValue'])
</script>

<template>
    <label class="field">
        <span v-if="label" class="label">{{ label }}</span>

        <input
            :type="type"
            :value="modelValue"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :class="{ invalid: error }"
            @input="emit('update:modelValue', $event.target.value)"
        >

        <em v-if="error">{{ error }}</em>
    </label>
</template>

<style scopen lang="scss">
    .field {
        display: grid;
        gap: 7px;
        margin-bottom: 14px;
    }

    .label {
        font-size: 11.5px;
        color: var(--muted);
    }

    input {
        min-width: 0;
        height: 36px;
        padding: 0 12px;
        background: var(--control);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        font-size: 12.5px;

        &::placeholder { color: var(--faint); }

        &:focus {
            outline: none;
            border-color: var(--accent-line);
        }

        &.invalid { border-color: var(--warn); }
    }

    em {
        font-style: normal;
        font-size: 11.5px;
        color: var(--warn);
    }
</style>
