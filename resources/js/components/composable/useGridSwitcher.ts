
import { useLocalStorage } from '../composable/useLocalStorage';
import type GridMode from '../types/gridModeTerm';
export default function useGridSwitcher() {
	const defaultValue='list' as GridMode;
	const localStorageGridLyoutKey ='grid-layout' as string;

	const storeStatus = useLocalStorage(defaultValue,localStorageGridLyoutKey);

	const getStoredLayout = async ()=> {
		return storeStatus;
        
	};
	const storeLayout = (mode:GridMode)=> {
		return storeStatus.value = mode;
        
	};

	return {getStoredLayout,storeLayout};
}