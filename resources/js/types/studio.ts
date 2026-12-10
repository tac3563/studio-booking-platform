export type StudioRole = 'owner' | 'instructor' | 'member';

export type CurrentStudio = {
    name: string;
    slug: string;
    role: StudioRole;
};

export type StudioSummary = {
    id: number;
    name: string;
    slug: string;
    role: StudioRole;
    roleLabel: string;
};

export type StudioSettings = {
    name: string;
    timezone: string;
    cancellationWindowHours: number;
};

export type StudioMember = {
    id: number;
    name: string;
    email: string;
    role: StudioRole;
    roleLabel: string;
    joinedAt: string | null;
    credits: number;
};

export type StaffInvitationStatus = 'pending' | 'expired' | 'accepted';

export type StaffInvitationDetails = {
    studioName: string;
    email: string;
    invitedBy: string | null;
    status: StaffInvitationStatus;
};

export type PendingStaffInvitation = {
    id: number;
    email: string;
    invitedBy: string | null;
    expiresAt: string;
    expired: boolean;
};

export type ClassTypeSummary = {
    id: number;
    name: string;
    durationMinutes: number;
    capacity: number;
};

export type ClassTypeDetails = ClassTypeSummary & {
    description: string | null;
};

export type ClassScheduleSummary = {
    id: number;
    classTypeName: string;
    instructorName: string | null;
    weekday: number;
    startsAt: string;
    startsOn: string;
    endsOn: string | null;
};

export type ScheduleOption = {
    id: number;
    name: string;
};

export type CreditPackSummary = {
    id: number;
    name: string;
    credits: number;
    price: string;
    active: boolean;
};

// The price as the owner types it, like "55.00", rather than formatted.
export type CreditPackDetails = CreditPackSummary;

export type CreditPackForSale = Omit<CreditPackSummary, 'active'>;

export type StudioWeekOverview = {
    label: string;
    classes: number;
    placesBooked: number;
    capacity: number;
    percentFull: number | null;
    sales: { count: number; credits: number; total: string };
    newMembers: number;
};

export type ClassTypeFill = {
    id: number;
    name: string;
    classes: number;
    capacity: number;
    placesBooked: number;
    percentFull: number;
};
