import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
    
        <img
            src="/assets/images/logo.png"
            alt="dpms"
            className="h-auto w-48 object-contain"
        />
       
    );
}
