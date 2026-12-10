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
