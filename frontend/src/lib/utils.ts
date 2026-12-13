import { clsx } from 'clsx';
import type { ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}

/** Vibração curta de confirmação (Android). No iPhone não faz nada. */
export function vibrar(ms = 12): void {
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        navigator.vibrate(ms);
    }
}

/** Matiz estável a partir de um texto, para cada evento sem capa ter "sua" cor. */
export function matizDe(texto: string): number {
    let hash = 0;

    for (const letra of texto) {
        hash = (hash * 31 + letra.charCodeAt(0)) | 0;
    }

    return Math.abs(hash) % 360;
}
