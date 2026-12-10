export type StudioRole = 'owner' | 'instructor' | 'member';

export type StudioSummary = {
    id: number;
    name: string;
    slug: string;
    role: StudioRole;
    roleLabel: string;
};
