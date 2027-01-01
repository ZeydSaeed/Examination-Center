export type Branch = {
    uuid: string;
    name: string;
    /** The one number of all the subjects shared in it. */
    shared_number: number | null;
};

export type Specialty = {
    uuid: string;
    name: string;
    branch: string;
    /** Its subjects belong to every specialty of the branch. */
    covers_branch: boolean;
};

export type Subject = {
    uuid: string;
    name: string;
    specialties: string[];
    /** Belongs to every branch and specialty. */
    is_common: boolean;
    /** The branches where it takes the branch's shared number. */
    shared_in: string[];
    /** Elsewhere: its own in each specialty. */
    numbers: Record<string, number>;
};

export type StudyPlan = {
    branches: Branch[];
    specialties: Specialty[];
    subjects: Subject[];
};

/** Whether a specialty studies a subject, by itself or through its branch. */
export function studies(
    specialty: Specialty,
    subject: Subject,
    specialties: Specialty[],
): boolean {
    return (
        subject.is_common ||
        subject.specialties.includes(specialty.uuid) ||
        specialties.some(
            (other) =>
                other.covers_branch &&
                other.branch === specialty.branch &&
                subject.specialties.includes(other.uuid),
        )
    );
}
