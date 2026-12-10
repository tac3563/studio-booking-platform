export type CreditHistoryEntry = {
    id: number;
    date: string;
    reason: string;
    note: string | null;
    amount: number;
};
