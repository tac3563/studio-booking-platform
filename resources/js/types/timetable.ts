export type PublicStudio = {
    name: string;
    slug: string;
    timezone: string;
};

export type TimetableWeek = {
    start: string;
    label: string;
    previous: string;
    next: string;
    isCurrent: boolean;
};

export type TimetableSession = {
    id: number;
    startsAt: string;
    endsAt: string;
    durationMinutes: number;
    classTypeName: string;
    instructorName: string | null;
    capacity: number;
    placesLeft: number;
    started: boolean;
    cancelled: boolean;
    booked: boolean;
    waitlisted: boolean;
};

export type TimetableDay = {
    date: string;
    label: string;
    sessions: TimetableSession[];
};

export type TimetableFilters = {
    classType: number | null;
    instructor: number | null;
};

export type StudioSession = {
    id: number;
    startsAt: string;
    classTypeName: string;
    instructorName: string | null;
    capacity: number;
    placesTaken: number;
    waiting: number;
    cancelled: boolean;
    started: boolean;
};

export type StudioSessionDay = {
    date: string;
    label: string;
    sessions: StudioSession[];
};

export type TeachingSession = Pick<
    StudioSession,
    | 'id'
    | 'startsAt'
    | 'classTypeName'
    | 'capacity'
    | 'placesTaken'
    | 'cancelled'
>;

export type TeachingDay = {
    date: string;
    label: string;
    sessions: TeachingSession[];
};

export type RegisterSession = {
    id: number;
    classTypeName: string;
    instructorName: string | null;
    day: string;
    startsAt: string;
    capacity: number;
    cancelled: boolean;
    registerOpen: boolean;
};

export type RegisterBooking = {
    id: number;
    name: string;
    status: 'booked' | 'attended' | 'no_show';
};
