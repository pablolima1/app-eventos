import { useId } from 'react';
import type { SVGAttributes } from 'react';

/** Símbolo do app: pino de mapa com o check recortado. Pinta com `fill-current`, como antes. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    const mask = useId();

    return (
        <svg {...props} viewBox="19 9 62 83" xmlns="http://www.w3.org/2000/svg">
            <mask id={mask}>
                <rect width="100" height="100" fill="#fff" />
                <path
                    d="M38.5 41 L47 49.5 L62 33.5"
                    fill="none"
                    stroke="#000"
                    strokeWidth="8.5"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </mask>
            <path
                d="M50 88 L27.5 56.5 A27 27 0 1 1 72.5 56.5 Z"
                stroke="currentColor"
                strokeWidth="4"
                strokeLinejoin="round"
                mask={`url(#${mask})`}
            />
        </svg>
    );
}
