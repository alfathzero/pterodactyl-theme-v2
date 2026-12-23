import type { ComponentType } from 'react';
import Widgets from './Widgets';

export default function Dashboard({ Default }: { Default?: ComponentType<any> }) {
    return (
        <div className='alfa-w-dashboard'>
            <Widgets />
            {Default ? <Default /> : null}
        </div>
    );
}
