import { computed } from 'vue';

/**
 * Counts the characters of a field against a recommended maximum, which is a warning, never a block.
 * `level`: `empty`, `short` (under half the maximum), `over` (past it) or `ok`.
 */
export default function useCharsCounter(input, maxLength) {
    const charCount = computed(() => String(input.value ?? '').length);
    const isLimitExceeded = computed(() => charCount.value > maxLength);
    const level = computed(() => {
        if (charCount.value === 0) {
            return 'empty';
        }
        if (isLimitExceeded.value) {
            return 'over';
        }

        return charCount.value < maxLength / 2 ? 'short' : 'ok';
    });
    const fill = computed(() => Math.min(100, (charCount.value / maxLength) * 100));

    return { charCount, isLimitExceeded, level, fill };
}
