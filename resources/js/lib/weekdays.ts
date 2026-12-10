import { trans } from 'laravel-vue-i18n';

export const isoWeekdays = [1, 2, 3, 4, 5, 6, 7] as const;

const weekdayNames: Record<number, string> = {
    1: 'Monday',
    2: 'Tuesday',
    3: 'Wednesday',
    4: 'Thursday',
    5: 'Friday',
    6: 'Saturday',
    7: 'Sunday',
};

export function weekdayName(isoWeekday: number): string {
    return trans(weekdayNames[isoWeekday] ?? '');
}
