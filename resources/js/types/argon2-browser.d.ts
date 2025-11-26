declare module 'argon2-browser' {
    export interface Argon2Options {
        pass: string | Uint8Array;
        salt: Uint8Array;
        time: number;
        mem: number;
        parallelism: number;
        hashLen: number;
        type: 1 | 2;
    }

    export interface Argon2Result {
        encoded: string;
        hash: Uint8Array;
    }

    export function hash(options: Argon2Options): Promise<Argon2Result>;
    export function verify(options: Argon2Options & { encoded: string }): Promise<boolean>;
}