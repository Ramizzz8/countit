import type { SVGAttributes } from 'react';

/** Tres columnas que crecen: la marca de Countit. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <rect x="3" y="13" width="4.5" height="8" rx="0.5" />
            <rect x="9.75" y="8" width="4.5" height="13" rx="0.5" />
            <rect x="16.5" y="3" width="4.5" height="18" rx="0.5" />
        </svg>
    );
}
