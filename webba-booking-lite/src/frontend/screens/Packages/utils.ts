import { PackageProduct } from './PackagePurchaseContext'

export const isServiceCoveredByPackage = (
    serviceId: number | string,
    product: PackageProduct
): boolean => {
    if (product.applicable_for_all_services) {
        return true
    }
    const ids = product.services || []
    return ids.some((id) => Number(id) === Number(serviceId))
}

export const filterPackageProductsForService = (
    products: PackageProduct[],
    serviceId?: number | string | null
): PackageProduct[] => {
    if (serviceId == null || serviceId === '') {
        return products
    }
    return products.filter((product) =>
        isServiceCoveredByPackage(serviceId, product)
    )
}

export const serviceHasPurchasablePackage = (
    serviceId: number | string,
    products: PackageProduct[]
): boolean =>
    products.some((product) => isServiceCoveredByPackage(serviceId, product))
