import { createRoot } from 'react-dom/client'
import { StrictMode } from 'react'
import '../store/frontend'
import '../store/backend'
import '../admin/App.scss'
import '../assets/frontend.scss'
import { BookingManagementDashboard } from './BookingManagementDashboard'

const mountedAttribute = 'data-wbk-react-mounted'

const isMounted = (element) => element.getAttribute(mountedAttribute) === '1'

const markAsMounted = (element) => {
    element.setAttribute(mountedAttribute, '1')
}

const isManagementContainer = (element) =>
    element.id === 'wbk_booking_management' ||
    element.classList.contains('wbk_booking_management')

const mountBookingManagement = (root = document) => {
    const containers = []

    if (root.nodeType === Node.ELEMENT_NODE && isManagementContainer(root)) {
        containers.push(root)
    }

    if (typeof root.querySelectorAll === 'function') {
        root
            .querySelectorAll('#wbk_booking_management, .wbk_booking_management')
            .forEach((element) => {
                containers.push(element)
            })
    }

    containers.forEach((container) => {
        if (isMounted(container)) {
            return
        }

        markAsMounted(container)
        createRoot(container).render(
            <StrictMode>
                <BookingManagementDashboard />
            </StrictMode>
        )
    })
}

const mountApps = (root = document) => {
    mountBookingManagement(root)
}

mountApps(document)

if (typeof MutationObserver !== 'undefined') {
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return
                }

                if (
                    node.id === 'wbk_booking_management' ||
                    node.classList?.contains('wbk_booking_management') ||
                    node.querySelector?.(
                        '#wbk_booking_management, .wbk_booking_management'
                    )
                ) {
                    mountApps(node)
                }
            })
        })
    })

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true,
    })
}

window.addEventListener('wbk:mount-react-app', () => {
    mountApps(document)
})
