export type UpcomingBooking = {
    id: number;
    classTypeName: string;
    instructorName: string | null;
    date: string;
    startsAt: string;
    refundable: boolean;
    refundDeadline: string;
};
